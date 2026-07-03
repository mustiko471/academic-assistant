<?php

namespace App\Filament\Resources\AccessPolicies\Pages;

use App\Filament\Resources\AccessPolicies\AccessPolicyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAccessPolicy extends CreateRecord
{
    protected static string $resource = AccessPolicyResource::class;
}
