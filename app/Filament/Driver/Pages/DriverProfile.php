<?php

namespace App\Filament\Driver\Pages;

use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DriverProfile extends DriverPage
{
    protected static ?string $slug = 'account';

    protected static ?string $title = 'My vehicle';

    protected static ?string $navigationLabel = 'My vehicle';

    protected static ?int $navigationSort = 1;

    protected static string|UnitEnum|null $navigationGroup = 'Account';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static bool $isDiscovered = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return AdminAccess::isDriver();
    }

    public function mount(): void
    {
        $user = AdminAccess::user();
        $driver = $user?->deliveryDriver;

        $this->form->fill([
            'name' => $user?->name,
            'phone' => $user?->phone,
            'status' => $driver?->status ?? 'available',
            'vehicle_type' => $driver?->vehicle_type,
            'vehicle_number' => $driver?->vehicle_number,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Availability')
                    ->description('Operations uses this when assigning the next job.')
                    ->schema([
                        Select::make('status')
                            ->label('I am')
                            ->options([
                                'available' => 'Available for jobs',
                                'busy' => 'Busy on a delivery',
                                'inactive' => 'Off duty',
                            ])
                            ->required(),
                    ]),
                Section::make('Vehicle')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('phone')
                            ->label('Phone')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('vehicle_type')
                            ->maxLength(80)
                            ->placeholder('Motorcycle, van…'),
                        TextInput::make('vehicle_number')
                            ->maxLength(40)
                            ->placeholder('Registration'),
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([
                EmbeddedSchema::make('form'),
            ])
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $driver = AdminAccess::user()?->deliveryDriver;

        if (! $driver) {
            Notification::make()->title('No driver profile is linked to this account.')->danger()->send();

            return;
        }

        $data = $this->form->getState();

        $driver->update([
            'status' => $data['status'],
            'vehicle_type' => $data['vehicle_type'] ?? null,
            'vehicle_number' => $data['vehicle_number'] ?? null,
        ]);

        Notification::make()->title('Saved')->success()->send();
    }
}
