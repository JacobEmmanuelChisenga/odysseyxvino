<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\PrependsStaffHomeBreadcrumb;
use App\Models\Setting;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StaffSettings extends Page
{
    use PrependsStaffHomeBreadcrumb;
    protected static ?string $slug = 'app-settings';

    protected static ?string $title = 'App settings';

    protected static ?string $navigationLabel = 'App settings';

    protected static ?int $navigationSort = 91;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static bool $isDiscovered = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Role → setting groups they may manage.
     *
     * @var array<string, list<string>>
     */
    private const ROLE_GROUPS = [
        'super_admin' => ['general', 'delivery', 'chat', 'support'],
        'admin' => ['general', 'delivery', 'chat', 'support'],
        'operations' => ['delivery'],
        'store_staff' => ['delivery', 'general'],
        'finance' => ['general', 'support'],
        'moderator' => ['chat'],
        'experience_coordinator' => ['support'],
    ];

    public static function canAccess(): bool
    {
        if (! AdminAccess::isStaff()) {
            return false;
        }

        return static::groupsForCurrentRole() !== [];
    }

    /**
     * @return list<string>
     */
    public static function groupsForCurrentRole(): array
    {
        $role = AdminAccess::normalizedRole();

        return self::ROLE_GROUPS[$role] ?? [];
    }

    public function mount(): void
    {
        $this->form->fill([
            'app_currency' => Setting::query()->where('key', 'app.currency')->value('value') ?? 'ZMW',
            'delivery_min_order_amount' => Setting::query()->where('key', 'delivery.min_order_amount')->value('value') ?? '100',
            'delivery_free_threshold' => Setting::query()->where('key', 'delivery.free_threshold')->value('value') ?? '500',
            'chat_enabled' => (Setting::query()->where('key', 'chat.enabled')->value('value') ?? '1') === '1',
            'support_phone' => Setting::query()->where('key', 'support.phone')->value('value') ?? '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $groups = static::groupsForCurrentRole();
        $components = [];

        if (in_array('general', $groups, true)) {
            $components[] = Section::make('General')
                ->description('Store-wide defaults for Odyssey X Vino.')
                ->schema([
                    TextInput::make('app_currency')
                        ->label('Currency')
                        ->required()
                        ->maxLength(8)
                        ->helperText('Shown across catalog, carts, and reports.'),
                ]);
        }

        if (in_array('delivery', $groups, true)) {
            $components[] = Section::make('Delivery')
                ->description('Order thresholds for wine delivery.')
                ->columns(2)
                ->schema([
                    TextInput::make('delivery_min_order_amount')
                        ->label('Minimum order (ZMW)')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    TextInput::make('delivery_free_threshold')
                        ->label('Free delivery from (ZMW)')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                ]);
        }

        if (in_array('chat', $groups, true)) {
            $components[] = Section::make('Community')
                ->description('Community chat controls.')
                ->schema([
                    Toggle::make('chat_enabled')
                        ->label('Enable community chat')
                        ->inline(false),
                ]);
        }

        if (in_array('support', $groups, true)) {
            $components[] = Section::make('Support')
                ->description('Customer support contact shown in the app.')
                ->schema([
                    TextInput::make('support_phone')
                        ->label('Support phone')
                        ->tel()
                        ->required()
                        ->maxLength(20),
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
        $groups = static::groupsForCurrentRole();
        $data = $this->form->getState();

        if (in_array('general', $groups, true)) {
            $this->upsertSetting('app.currency', (string) $data['app_currency'], 'text');
        }

        if (in_array('delivery', $groups, true)) {
            $this->upsertSetting('delivery.min_order_amount', (string) $data['delivery_min_order_amount'], 'number');
            $this->upsertSetting('delivery.free_threshold', (string) $data['delivery_free_threshold'], 'number');
        }

        if (in_array('chat', $groups, true)) {
            $this->upsertSetting('chat.enabled', ! empty($data['chat_enabled']) ? '1' : '0', 'boolean');
        }

        if (in_array('support', $groups, true)) {
            $this->upsertSetting('support.phone', (string) $data['support_phone'], 'text');
        }

        Notification::make()->title('App settings saved')->success()->send();
    }

    private function upsertSetting(string $key, string $value, string $type): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type],
        );
    }
}
