<?php

namespace App\Jobs;

use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use RuntimeException;

class IngestDocumentToAiJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(public readonly int $documentId)
    {
    }

    public function handle(): void
    {
        $document = Document::query()->with('category')->find($this->documentId);

        if (! $document || ! $document->file_path) {
            return;
        }

        $disk = config('app.app_storage_disk');
        $storageDisk = Storage::disk($disk);

        if (! $storageDisk->exists($document->file_path)) {
            Log::warning('AI ingest skipped. File not found.', [
                'document_id' => $document->id,
                'file_path' => $document->file_path,
                'disk' => $disk,
            ]);

            return;
        }

        $sourceMode = config('services.ai_ingestion.source_mode', 'path');
        $sourceUrl = $sourceMode === 'url'
            ? rtrim((string) config('app.app_file_url'), '/').'/'.ltrim($document->file_path, '/')
            : $storageDisk->path($document->file_path);

        $baseUrl = rtrim((string) config('services.ai_ingestion.base_url'), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('AI ingestion base URL is empty.');
        }

        $token = (string) config('services.ai_ingestion.token');

        $request = Http::timeout((int) config('services.ai_ingestion.timeout', 20));
        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $response = $request->post("{$baseUrl}/ingest", [
            'document_id' => $document->id,
            'title' => $document->title,
            'category' => $document->category?->name,
            'source_url' => $sourceUrl,
        ]);

        if ($response->failed()) {
            Log::error('AI ingest failed.', [
                'document_id' => $document->id,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            throw new RuntimeException('AI ingest returned failed HTTP status.');
        }

        $document->forceFill([
            'indexed_at' => Carbon::now(),
        ])->saveQuietly();
    }
}
