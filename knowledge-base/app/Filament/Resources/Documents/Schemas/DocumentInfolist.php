<?php

namespace App\Filament\Resources\Documents\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

class DocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Document')
                    ->schema([
                        TextEntry::make('title'),
                        TextEntry::make('category.name')
                            ->label('Category'),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('uploader.name'),
                        TextEntry::make('file_extension'),
                        TextEntry::make('file_size')
                            ->formatStateUsing(
                                fn($state)
                                => Number::fileSize($state)
                            ),
                        TextEntry::make('published_at')
                            ->dateTime('d M Y'),
                        TextEntry::make('indexed_at')
                            ->dateTime('d M Y'),
                        TextEntry::make('descp')
                            ->label('Description')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }
}
