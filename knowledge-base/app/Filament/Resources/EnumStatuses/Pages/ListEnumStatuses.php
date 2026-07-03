<?php

namespace App\Filament\Resources\EnumStatuses\Pages;

use App\Filament\Resources\EnumStatuses\EnumStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListEnumStatuses extends ListRecords
{
    protected static string $resource = EnumStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add New')
                ->icon(Heroicon::DocumentPlus)
                ->color('info'),
        ];
    }
}
