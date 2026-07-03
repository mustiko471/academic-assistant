<?php

namespace App\Filament\Resources\AccessPolicies\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AccessPolicyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Policy Configuration')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        Textarea::make('guest_restricted_keywords')
                            ->label('Guest Restricted Keywords')
                            ->rows(4)
                            ->helperText('Pisahkan dengan koma. Contoh: pendaftaran,test masuk,upload berkas')
                            ->columnSpanFull(),
                        Textarea::make('guest_notice')
                            ->label('Guest Notice')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('allow_guest_chat')
                            ->label('Allow Guest Chat')
                            ->default(true)
                            ->required(),
                        Toggle::make('enforce_guest_general_only')
                            ->label('Enforce Guest General Topics Only')
                            ->default(true)
                            ->required(),
                        Toggle::make('allow_guest_feedback')
                            ->label('Allow Guest Feedback')
                            ->default(false)
                            ->required(),
                        Toggle::make('allow_guest_history')
                            ->label('Allow Guest History')
                            ->default(false)
                            ->required(),
                        Toggle::make('allow_guest_admission')
                            ->label('Allow Guest Admission')
                            ->default(false)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
