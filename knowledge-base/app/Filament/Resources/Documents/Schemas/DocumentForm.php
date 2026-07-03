<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Models\EnumStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Document Information')
                    ->schema([
                        Select::make('category_id')
                            ->label('Category')
                            ->placeholder('Pilih kategori dokumen')
                            ->helperText('Contoh: Kurikulum (PDF), Biaya Kuliah, FAQ PMB, Jadwal Akademik, SOP Kampus')
                            ->relationship(
                                name: 'category',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn(Builder $query) => $query
                                    ->where('is_active', true)
                                    ->orderBy('name')
                            )
                            ->searchable()
                            ->preload()
                            ->noSearchResultsMessage('Kategori tidak ditemukan. Tambahkan kategori baru di menu Categories.')
                            ->required(),
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                fn($state, Set $set)
                                => $set('slug', Str::slug($state))
                            ),
                        TextInput::make('slug')
                            ->required(),
                        Textarea::make('descp')
                            ->label('Description')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->columns(2),
                Section::make('Document File')
                    ->schema([
                        FileUpload::make('file_path')
                            ->label('Upload')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Lampirkan dokumen yang akan menjadi knowledge base.')
                            ->helperText('Ukuran max 10 MB')
                            ->multiple(false)
                            ->maxFiles(1)
                            // ->maxParallelUploads(1)
                            ->fetchFileInformation(true)
                            ->maxSize(10240) // in KB
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'text/plain',
                            ])
                            // ->image()
                            ->openable()
                            ->uploadingMessage('Uploading your file...')
                            ->disk(config('app.app_storage_disk'))
                            ->storeFileNamesIn('file_name')
                            ->directory('knowledge-base')
                            ->afterStateUpdated(function ($state, Set $set) {
                                if (! $state) {
                                    return;
                                }

                                $file = is_array($state) ? reset($state) : $state;

                                // Only proceed if it's actually an uploaded file object, not a path string
                                if (! $file instanceof TemporaryUploadedFile) {
                                    return;
                                }

                                $set('file_extension', $file->getClientOriginalExtension());
                                $set('mime_type', $file->getMimeType());
                                $set('file_size', $file->getSize());
                            })
                            ->saveUploadedFileUsing(function ($file, $record) {
                                Log::info('File uploaded:', [
                                    'originalName' => $file->getClientOriginalName(),
                                    'path' => $file->getRealPath(),
                                    'size' => $file->getSize(),
                                ]);

                                // Hapus file lama jika ada
                                if ($record && $record->file_path) {
                                    Storage::disk(config('app.app_storage_disk'))->delete($record->file_path);
                                }

                                // return $file->store('knowledge-base', config('app.app_storage_disk'));
                                $path = $file->store(
                                    'knowledge-base',
                                    config('app.app_storage_disk')
                                );

                                // Simpan metadata ke model saat edit
                                if ($record) {
                                    $record->update([
                                        'file_extension' => $file->getClientOriginalExtension(),
                                        'mime_type'      => $file->getMimeType(),
                                        'file_size'      => $file->getSize(),
                                    ]);
                                }

                                return $path;
                            })
                            ->required()
                            ->columnSpanFull(),
                        Hidden::make('file_extension')->dehydrated(true),
                        Hidden::make('mime_type')->dehydrated(true),
                        Hidden::make('file_size')->dehydrated(true),
                    ])
                    ->columnSpanFull(),
                Section::make('Publication')
                    ->schema([
                        Select::make('status')
                            ->options(EnumStatus::where('code', 'doc_status')
                                ->where('is_active', true)
                                ->pluck('name', 'value')),
                        DateTimePicker::make('published_at')
                            ->native(false)
                            ->closeOnDateSelection(true)
                            ->prefixIcon(Heroicon::CalendarDays),
                    ])
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }
}
