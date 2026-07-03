<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Exports\UserExporter;
use App\Models\EnumStatus;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->persistFiltersInSession(false)
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('registration_source')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'assistant' => 'AI Assistant',
                        'filament' => 'Filament',
                        default => ucfirst((string) $state),
                    })
                    ->sortable(),
                IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean(fn($record) => ! is_null($record->email_verified_at)),
                TextColumn::make('otp_sent_at')
                    ->label('Last OTP Sent')
                    ->since(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->sortable(),
                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Active Status')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('createdBy.name')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updatedBy.name')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('registration_source')
                    ->label('Registration Source')
                    ->options([
                        'filament' => 'Filament',
                        'assistant' => 'AI Assistant',
                    ])
                    ->indicator('Registration source')
                    ->native(false)
                    ->preload(),
                SelectFilter::make('is_active')
                    ->options(EnumStatus::where('code', 'boolean')
                        ->where('is_active', true)
                        ->pluck('name', 'value'))
                    ->label('Active status')
                    ->indicator('Active status')
                    ->native(false)
                    ->preload()
                    ->columnSpanFull(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('resendOtp')
                        ->label('Resend OTP')
                        ->icon(Heroicon::Envelope)
                        ->visible(fn($record) => is_null($record->email_verified_at) && $record->registration_source === 'assistant')
                        ->action(function ($record) {
                            $baseUrl = rtrim((string) config('services.ai_assistant.base_url'), '/');
                            $adminToken = (string) config('services.ai_assistant.admin_token');
                            $timeout = (int) config('services.ai_assistant.timeout', 20);

                            $request = Http::timeout($timeout);
                            if ($adminToken !== '') {
                                $request = $request->withToken($adminToken);
                            }

                            $response = $request->post("{$baseUrl}/auth/admin/resend-otp", [
                                'email' => $record->email,
                            ]);

                            if ($response->failed()) {
                                Notification::make()
                                    ->danger()
                                    ->title('Failed')
                                    ->body('Failed resend OTP to user email.')
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Success!')
                                ->body('OTP sent to user email successfully.')
                                ->send();
                        }),
                    ViewAction::make(),
                    EditAction::make()
                        ->hidden(fn($record) => $record->hasRole(['superuser'])),
                    DeleteAction::make()
                        ->hidden(fn($record) => $record->hasRole(['superuser']))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Success!')
                                ->body('The data deleted successfully.')
                        ),
                ])
                    ->button()
                    ->label('Actions')
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                ExportAction::make()
                    ->label('Export (.xlsx)')
                    ->icon(Heroicon::DocumentArrowDown)
                    ->exporter(UserExporter::class)
                    ->formats([ExportFormat::Xlsx])
                    ->chunkSize(100)
            ]);
    }
}
