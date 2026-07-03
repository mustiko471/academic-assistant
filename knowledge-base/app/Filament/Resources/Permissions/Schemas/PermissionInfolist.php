<?php

namespace App\Filament\Resources\Permissions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PermissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('guard_name'),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
            ]);
    }
}
