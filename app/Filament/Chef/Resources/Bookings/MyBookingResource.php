<?php

namespace App\Filament\Chef\Resources\Bookings;

use App\Filament\Chef\Resources\Bookings\Pages\ListMyBookings;
use App\Filament\Chef\Resources\Bookings\Pages\ViewMyBooking;
use App\Models\ExperienceBooking;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MyBookingResource extends Resource
{
    protected static ?string $model = ExperienceBooking::class;

    protected static ?string $recordTitleAttribute = 'booking_number';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'My experiences';

    protected static ?string $modelLabel = 'experience';

    protected static ?string $pluralModelLabel = 'my experiences';

    protected static ?string $slug = 'experiences';

    public static function canAccess(): bool
    {
        return AdminAccess::isChef();
    }

    public static function getEloquentQuery(): Builder
    {
        $chefId = AdminAccess::user()?->chef?->id;

        return parent::getEloquentQuery()
            ->with(['user', 'menu', 'addons', 'address', 'package'])
            ->where('chef_id', $chefId ?: 0)
            ->latest('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MyBookingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MyBookingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMyBookings::route('/'),
            'view' => ViewMyBooking::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
