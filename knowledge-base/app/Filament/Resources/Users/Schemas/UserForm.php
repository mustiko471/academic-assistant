<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\Pages\CreateUser;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tuliskan nama lengkap user.')
                            ->maxLength(50)
                            ->required(),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Pastikan email yang dimasukkan valid dan dapat diakses. Harus email institusi, tidak boleh email pribadi. Contoh: user@prasetiyamulya.ac.id')
                            ->maxLength(50)
                            ->required(),
                        DateTimePicker::make('email_verified_at')
                            ->native(false)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Bisa dikosongkan jika email belum terverifikasi.'),
                        TextInput::make('password')
                            ->password()
                            ->maxLength(50)
                            ->dehydrateStateUsing(fn($state) => Hash::make($state))
                            ->dehydrated(fn($state) => filled($state))
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Buat password yang kuat dan aman untuk user. Minimal 8 karakter, terdiri dari huruf besar, huruf kecil, angka, dan simbol. Default login menggunakan SSO Microsoft.')
                            ->required(fn(Page $livewire) => ($livewire instanceof CreateUser)),
                        Select::make('roles')
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn($query) => $query->where('id', '<>', 1)->orderBy('name')
                            )
                            ->native(false)
                            ->searchable()
                            ->preload()
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Pilih peran (role) user dalam sistem. Apa bila role tidak muncul, silahkan cek terlebih dahulu di menu Master Role.')
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Active Status')
                            ->onColor('success')
                            ->default(true)
                            ->hintIcon(Heroicon::InformationCircle)
                            ->hintIconTooltip('Tandai apakah user ini masih aktif atau tidak. Kalau sudah resign atau pindah kerja, nonaktifkan user ini.')
                            ->required()
                    ])
                    ->columns(2)
                    ->columnSpanFull()
            ]);
    }
}
