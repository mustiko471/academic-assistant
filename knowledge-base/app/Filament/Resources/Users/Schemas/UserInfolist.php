<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make()
                    ->schema([
                        RepeatableEntry::make('roles')
                            ->label('Role')
                            ->schema([
                                TextEntry::make('name'),
                                TextEntry::make('guard_name')
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->label('Email address'),
                        TextEntry::make('registration_source')
                            ->label('Registration Source'),
                        TextEntry::make('email_verified_at')
                            ->dateTime(),
                        TextEntry::make('otp_sent_at')
                            ->label('Last OTP Sent')
                            ->since(),
                        TextEntry::make('otp_expires_at')
                            ->label('OTP Expires At')
                            ->dateTime(),
                        TextEntry::make('created_at')
                            ->dateTime('d M Y'),
                        TextEntry::make('createdBy.name')
                            ->label('Created by'),
                        TextEntry::make('updated_at')
                            ->dateTime('d M Y'),
                        TextEntry::make('updatedBy.name')
                            ->label('Updated by'),
                        IconEntry::make('is_active')
                            ->label('Active status')
                            ->boolean()
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
            ]);
    }
}
