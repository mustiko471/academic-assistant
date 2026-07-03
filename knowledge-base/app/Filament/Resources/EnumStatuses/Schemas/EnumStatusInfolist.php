<?php

namespace App\Filament\Resources\EnumStatuses\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnumStatusInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('code'),
                        TextEntry::make('value'),
                        IconEntry::make('is_active')
                            ->label('Active Status')
                            ->boolean(),
                        TextEntry::make('descp')
                            ->label('Description')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->dateTime('d M Y'),
                        TextEntry::make('createdBy.name')
                            ->label('Created By'),
                        TextEntry::make('updated_at')
                            ->dateTime('d M Y'),
                        TextEntry::make('updatedBy.name')
                            ->label('Updated By')
                    ])
                    ->columns(2)
                    ->columnSpanFull()
            ]);
    }
}
