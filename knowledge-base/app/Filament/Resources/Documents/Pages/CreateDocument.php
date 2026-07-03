<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    /**
     * Ensure required file metadata is always present before insert.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $filePath = (string) ($data['file_path'] ?? '');
        if ($filePath === '') {
            return $data;
        }

        $disk = (string) config('app.app_storage_disk');
        $storage = Storage::disk($disk);
        $absolutePath = $storage->path($filePath);

        $fileNameForExt = (string) ($data['file_name'] ?? $filePath);
        $data['file_extension'] = strtolower(pathinfo($fileNameForExt, PATHINFO_EXTENSION));
        $data['mime_type'] = File::exists($absolutePath)
            ? (File::mimeType($absolutePath) ?: 'application/octet-stream')
            : 'application/octet-stream';
        $data['file_size'] = (int) ($storage->size($filePath) ?: 0);

        return $data;
    }
}
