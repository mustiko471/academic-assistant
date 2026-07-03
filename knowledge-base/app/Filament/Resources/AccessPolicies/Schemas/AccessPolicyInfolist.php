<?php

namespace App\Filament\Resources\AccessPolicies\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AccessPolicyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextEntry::make('name'),
                TextEntry::make('guest_restricted_keywords')
                    ->label('Guest Restricted Keywords'),
                TextEntry::make('guest_notice')
                    ->label('Guest Notice'),
                IconEntry::make('allow_guest_chat')
                    ->boolean(),
                IconEntry::make('enforce_guest_general_only')
                    ->boolean(),
                IconEntry::make('allow_guest_feedback')
                    ->boolean(),
                IconEntry::make('allow_guest_history')
                    ->boolean(),
                IconEntry::make('allow_guest_admission')
                    ->boolean(),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('updated_at')
                    ->dateTime(),
            ]);
    }
}
