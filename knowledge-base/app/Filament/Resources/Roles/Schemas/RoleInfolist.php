<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make([
                    TextEntry::make('name')
                        ->label('Role name'),
                    RepeatableEntry::make('permissions')
                        ->label('Permissions')
                        ->schema([
                            TextEntry::make('name'),
                            TextEntry::make('guard_name')
                        ])
                        ->columns(2)
                ])
                    // ->columns(2)
                    ->columnSpanFull()
            ]);
    }
}
