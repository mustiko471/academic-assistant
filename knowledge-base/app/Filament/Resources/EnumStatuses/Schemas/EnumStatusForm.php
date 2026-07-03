<?php

namespace App\Filament\Resources\EnumStatuses\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EnumStatusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('')
                    ->schema([
                        TextInput::make('name')
                            ->maxLength(50)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Nama ini akan ditampilkan pada pilihan dropdown, jadi gunakan nama yang mudah dimengerti oleh user.')
                            ->required(),
                        TextInput::make('code')
                            ->maxLength(20)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Kode ini digunakan sebagai nilai tetap pada sistem, gunakan format huruf kecil tanpa spasi. Kode ini tidak unik.')
                            ->required(),
                        TextInput::make('value')
                            ->maxLength(30)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Nilai ini akan disimpan sebagai value pada database sebagai representasi dari status ini.')
                            ->required(),
                        Textarea::make('descp')
                            ->label('Description')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tuliskan deskripsi yang menjelaskan status ini secara singkat.')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Active Status')
                            ->onColor('success')
                            ->default(true)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tandai status ini sebagai aktif atau tidak aktif.')
                            ->required()
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
