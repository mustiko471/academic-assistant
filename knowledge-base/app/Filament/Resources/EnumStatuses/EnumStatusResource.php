<?php

namespace App\Filament\Resources\EnumStatuses;

use App\Filament\Resources\EnumStatuses\Pages\CreateEnumStatus;
use App\Filament\Resources\EnumStatuses\Pages\EditEnumStatus;
use App\Filament\Resources\EnumStatuses\Pages\ListEnumStatuses;
use App\Filament\Resources\EnumStatuses\Pages\ViewEnumStatus;
use App\Filament\Resources\EnumStatuses\Schemas\EnumStatusForm;
use App\Filament\Resources\EnumStatuses\Schemas\EnumStatusInfolist;
use App\Filament\Resources\EnumStatuses\Tables\EnumStatusesTable;
use App\Models\EnumStatus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class EnumStatusResource extends Resource
{
    protected static ?string $model = EnumStatus::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::RectangleStack;

    // protected static ?string $recordTitleAttribute = 'name'; // Global search for column name

    protected static ?string $navigationLabel = 'Enum Status';

    protected static string | UnitEnum | null $navigationGroup = 'System Management';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return EnumStatusForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EnumStatusInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EnumStatusesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnumStatuses::route('/'),
            //     'create' => CreateEnumStatus::route('/create'),
            //     'view' => ViewEnumStatus::route('/{record}'),
            //     'edit' => EditEnumStatus::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
