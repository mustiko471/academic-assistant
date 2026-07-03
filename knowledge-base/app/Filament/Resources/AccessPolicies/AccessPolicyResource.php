<?php

namespace App\Filament\Resources\AccessPolicies;

use App\Filament\Resources\AccessPolicies\Pages\CreateAccessPolicy;
use App\Filament\Resources\AccessPolicies\Pages\EditAccessPolicy;
use App\Filament\Resources\AccessPolicies\Pages\ListAccessPolicies;
use App\Filament\Resources\AccessPolicies\Pages\ViewAccessPolicy;
use App\Filament\Resources\AccessPolicies\Schemas\AccessPolicyForm;
use App\Filament\Resources\AccessPolicies\Schemas\AccessPolicyInfolist;
use App\Filament\Resources\AccessPolicies\Tables\AccessPoliciesTable;
use App\Models\AccessPolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AccessPolicyResource extends Resource
{
    protected static ?string $model = AccessPolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Access Policy';

    protected static string | \UnitEnum | null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return AccessPolicyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AccessPolicyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AccessPoliciesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccessPolicies::route('/'),
            'create' => CreateAccessPolicy::route('/create'),
            'view' => ViewAccessPolicy::route('/{record}'),
            'edit' => EditAccessPolicy::route('/{record}/edit'),
        ];
    }
}
