<?php

namespace App\Filament\Resources\ExperienceBookings;

use App\Filament\Resources\ExperienceBookings\Pages\EditExperienceBooking;
use App\Filament\Resources\ExperienceBookings\Pages\ListExperienceBookings;
use App\Filament\Resources\ExperienceBookings\Pages\ViewExperienceBooking;
use App\Filament\Resources\ExperienceBookings\Schemas\ExperienceBookingForm;
use App\Filament\Resources\ExperienceBookings\Schemas\ExperienceBookingInfolist;
use App\Filament\Resources\ExperienceBookings\Tables\ExperienceBookingsTable;
use App\Filament\Concerns\ChecksStaffPermission;
use App\Models\ExperienceBooking;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ExperienceBookingResource extends Resource
{
    use ChecksStaffPermission;

    protected static string|array|null $staffPermission = ['experiences.bookings', 'experiences.bookings.own'];

    protected static ?string $model = ExperienceBooking::class;

    protected static ?string $recordTitleAttribute = 'booking_number';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Experiences';

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return AdminAccess::can('experiences.bookings') ? 'Bookings' : 'My experiences';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user', 'chef', 'menu', 'addons'])->latest('id');

        if (AdminAccess::can('experiences.bookings')) {
            return $query;
        }

        $chefId = AdminAccess::user()?->chef?->id;

        return $query->where('chef_id', $chefId ?: 0);
    }

    public static function form(Schema $schema): Schema
    {
        return ExperienceBookingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ExperienceBookingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExperienceBookingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExperienceBookings::route('/'),
            'view' => ViewExperienceBooking::route('/{record}'),
            'edit' => EditExperienceBooking::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
