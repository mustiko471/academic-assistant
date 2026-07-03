<?php

namespace App\Filament\Resources\EnumStatuses\Pages;

use App\Filament\Resources\EnumStatuses\EnumStatusResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEnumStatus extends ViewRecord
{
    protected static string $resource = EnumStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
