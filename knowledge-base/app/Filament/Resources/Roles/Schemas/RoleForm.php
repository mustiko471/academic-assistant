<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->unique(ignoreRecord: true)
                            ->minLength(3)
                            ->maxLength(50)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tuliskan nama role dengan huruf kecil tanpa spasi dan unique. Contoh : admin, editor, user, dll.')
                            ->required(),
                        Select::make('permissions')
                            ->multiple()
                            ->native(false)
                            ->relationship('permissions', 'name')
                            ->preload()
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Pilih permission / hak akses yang akan diberikan kepada role ini. Apabila permission tidak ada, silahkan cek terlebih dahulu di menu Permission.')
                            ->required()
                    ])
                    ->columns(2)
                    ->columnSpanFull()
            ]);
    }
}
