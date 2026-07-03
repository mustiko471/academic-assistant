<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('')
                    ->schema([
                        TextInput::make('name')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Nama kategori.')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                fn($state, Set $set)
                                => $set('slug', Str::slug($state))
                            ),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Slug kategori.')
                            ->required()
                            ->unique(ignoreRecord: true),

                        Textarea::make('descp')
                            ->label('Description')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Deskripsi kategori.')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Active Status')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tandai apakah kategori masih aktif atau tidak.')
                            ->onColor('success')
                            ->default(true)
                            ->required()
                    ])
                    ->columnSpanFull()
                    ->columns(2)
            ]);
    }
}
