<?php

namespace App\Filament\Resources\AiConversations\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AiConversationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Conversation')
                    ->schema([
                        TextEntry::make('session_id'),

                        TextEntry::make('user.name'),

                        TextEntry::make('embedding_model'),

                        TextEntry::make('llm_model'),

                        TextEntry::make('response_time_ms')
                            ->suffix(' ms'),

                        TextEntry::make('retrieved_documents'),
                    ])
                    ->columns(3),

                Section::make('Question')
                    ->schema([
                        TextEntry::make('question'),
                    ]),

                Section::make('Retrieved Context')
                    ->schema([
                        TextEntry::make('retrieved_context')
                            ->columnSpanFull(),
                    ]),

                Section::make('Answer')
                    ->schema([
                        TextEntry::make('answer')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
