<?php

namespace App\Filament\Resources\Permissions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PermissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('')
                    ->schema([
                        TextInput::make('name')
                            ->unique(ignoreRecord: true)
                            ->minLength(3)
                            ->maxLength(50)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tuliskan nama permission sesuai dengan CRUD unique. Contoh : create mstUser, read mstUser, update mstUser, delete mstUser.')
                            ->required()
                    ])
                    ->columnSpanFull()
            ]);
    }
}
