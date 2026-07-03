<?php

namespace App\Filament\Resources\AiConversations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AiConversationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session_id')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('question')
                    ->limit(60)
                    ->searchable(),

                TextColumn::make('llm_model')
                    ->badge(),

                TextColumn::make('response_time_ms')
                    ->suffix(' ms')
                    ->sortable(),

                IconColumn::make('is_helpful')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->dateTime(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
