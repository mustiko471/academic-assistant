<?php

namespace App\Filament\Resources\AccessPolicies\Pages;

use App\Filament\Resources\AccessPolicies\AccessPolicyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAccessPolicy extends EditRecord
{
    protected static string $resource = AccessPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
