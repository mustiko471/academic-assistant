<?php

namespace App\Observers;

use App\Jobs\IngestDocumentToAiJob;
use App\Models\Document;

class DocumentObserver
{
    /**
     * Field perubahan yang dianggap memengaruhi konten retrieval AI.
     *
     * @var array<int, string>
     */
    private const REINGEST_FIELDS = [
        'file_path',
        'file_name',
        'file_extension',
        'mime_type',
        'file_size',
        'title',
        'slug',
        'descp',
        'category_id',
        'status',
        'published_at',
    ];

    public function created(Document $document): void
    {
        if ($document->file_path) {
            IngestDocumentToAiJob::dispatch($document->id);
        }
    }

    public function updated(Document $document): void
    {
        if (! $document->file_path) {
            return;
        }

        if (! $document->wasChanged(self::REINGEST_FIELDS)) {
            return;
        }

        IngestDocumentToAiJob::dispatch($document->id);
    }
}
