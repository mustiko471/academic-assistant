<?php

namespace App\Filament\Resources\EnumStatuses\Pages;

use App\Filament\Resources\EnumStatuses\EnumStatusResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEnumStatus extends EditRecord
{
    protected static string $resource = EnumStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
