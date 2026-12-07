<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\PrependsStaffHomeBreadcrumb;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class StaffProfile extends Page
{
    use PrependsStaffHomeBreadcrumb;
    protected static ?string $slug = 'account';

    protected static ?string $title = 'Profile settings';

    protected static ?string $navigationLabel = 'Profile';

    protected static ?int $navigationSort = 90;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static bool $isDiscovered = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return AdminAccess::isStaff();
    }

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return 'Profile settings';
    }

    public function mount(): void
    {
        $user = AdminAccess::user();
        $driver = $user?->deliveryDriver;
        $chef = $user?->chef;

        $this->form->fill([
            'name' => $user?->name,
            'email' => $user?->email,
            'phone' => $user?->phone,
            'driver_status' => $driver?->status ?? 'available',
            'vehicle_type' => $driver?->vehicle_type,
            'vehicle_number' => $driver?->vehicle_number,
            'chef_status' => $chef?->status ?? 'available',
            'chef_bio' => $chef?->bio,
            'chef_photo' => $chef?->photo,
            'travel_buffer_minutes' => $chef?->travel_buffer_minutes ?? 60,
            'service_area' => $chef?->service_area,
            'password' => null,
            'password_confirmation' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $components = [
            Section::make('Account')
                ->description('Your Odyssey X Vino staff account details.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('email')
                        ->email()
                        ->disabled()
                        ->dehydrated(false),
                    TextInput::make('phone')
                        ->tel()
                        ->required()
                        ->maxLength(20),
                    Placeholder::make('role_display')
                        ->label('Role')
                        ->content(fn (): string => str_replace('_', ' ', (string) AdminAccess::normalizedRole(AdminAccess::user()))),
                ]),
            Section::make('Password')
                ->description('Leave blank to keep your current password.')
                ->columns(2)
                ->schema([
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->rule(Password::defaults())
                        ->dehydrated(fn ($state) => filled($state)),
                    TextInput::make('password_confirmation')
                        ->label('Confirm password')
                        ->password()
                        ->revealable()
                        ->same('password')
                        ->requiredWith('password')
                        ->dehydrated(false),
                ]),
        ];

        if (AdminAccess::isDriver()) {
            $components[] = Section::make('Driver availability')
                ->description('Operations uses this when assigning the next delivery.')
                ->columns(2)
                ->schema([
                    Select::make('driver_status')
                        ->label('I am')
                        ->options([
                            'available' => 'Available for jobs',
                            'busy' => 'Busy on a delivery',
                            'inactive' => 'Off duty',
                        ])
                        ->required(),
                    TextInput::make('vehicle_type')
                        ->maxLength(80)
                        ->placeholder('Motorcycle, van…'),
                    TextInput::make('vehicle_number')
                        ->maxLength(40)
                        ->placeholder('Registration'),
                ]);
        }

        if (AdminAccess::isChef()) {
            $components[] = Section::make('Chef profile')
                ->description('Shown when Odyssey X Vino assigns you to experiences.')
                ->columns(2)
                ->schema([
                    Select::make('chef_status')
                        ->label('Availability')
                        ->options([
                            'available' => 'Available',
                            'busy' => 'Busy',
                            'inactive' => 'Inactive',
                        ])
                        ->required(),
                    TextInput::make('travel_buffer_minutes')
                        ->label('Travel buffer (minutes)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(240)
                        ->required(),
                    TextInput::make('service_area')
                        ->maxLength(120)
                        ->placeholder('Lusaka, Ibex Hill…'),
                    FileUpload::make('chef_photo')
                        ->label('Photo')
                        ->image()
                        ->disk('public')
                        ->directory('chefs')
                        ->visibility('public')
                        ->columnSpanFull(),
                    Textarea::make('chef_bio')
                        ->label('Bio')
                        ->rows(4)
                        ->columnSpanFull(),
                ]);
        }

        return $schema
            ->components($components)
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
                            ->label('Save settings')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $user = AdminAccess::user();

        if (! $user) {
            Notification::make()->title('You are not signed in.')->danger()->send();

            return;
        }

        $data = $this->form->getState();

        $user->forceFill([
            'name' => $data['name'],
            'phone' => $data['phone'],
        ]);

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        $user->save();

        if (AdminAccess::isDriver()) {
            $driver = $user->deliveryDriver;
            if (! $driver) {
                Notification::make()->title('No driver profile is linked to this account.')->danger()->send();

                return;
            }

            $driver->update([
                'status' => $data['driver_status'],
                'vehicle_type' => $data['vehicle_type'] ?? null,
                'vehicle_number' => $data['vehicle_number'] ?? null,
            ]);
        }

        if (AdminAccess::isChef()) {
            $chef = $user->chef;
            if (! $chef) {
                Notification::make()->title('No chef profile is linked to this account.')->danger()->send();

                return;
            }

            $chef->update([
                'name' => $data['name'],
                'status' => $data['chef_status'],
                'bio' => $data['chef_bio'] ?? null,
                'photo' => $data['chef_photo'] ?? null,
                'travel_buffer_minutes' => (int) ($data['travel_buffer_minutes'] ?? 60),
                'service_area' => $data['service_area'] ?? null,
            ]);
        }

        $this->form->fill([
            ...$data,
            'password' => null,
            'password_confirmation' => null,
            'email' => $user->email,
        ]);

        Notification::make()->title('Profile settings saved')->success()->send();
    }
}
