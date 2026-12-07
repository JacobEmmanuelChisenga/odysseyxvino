<?php

namespace App\Filament\Resources\Packages\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Package')
                ->persistTabInQueryString()
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Basics')
                        ->icon('heroicon-o-information-circle')
                        ->schema([
                            Section::make('Basic information')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('name')
                                        ->required()
                                        ->maxLength(200)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, callable $set, $get): void {
                                            if (! filled($get('slug'))) {
                                                $set('slug', Str::slug((string) $state));
                                            }
                                        })
                                        ->columnSpanFull(),
                                    TextInput::make('slug')
                                        ->required()
                                        ->unique(ignoreRecord: true)
                                        ->maxLength(200),
                                    Select::make('package_category_id')
                                        ->label('Category')
                                        ->relationship('category', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->createOptionForm([
                                            TextInput::make('name')->required(),
                                            TextInput::make('slug')->required(),
                                            Toggle::make('status')->default(true),
                                        ]),
                                    Select::make('package_type')
                                        ->label('Package type')
                                        ->options([
                                            'wine_package' => 'Wine package',
                                            'food_wine_package' => 'Wine + food package',
                                            'wine_experience' => 'Wine experience / tasting',
                                            'food_package' => 'Food package',
                                            'chef_experience' => 'Chef experience',
                                            'wine_chef_experience' => 'Wine + chef experience',
                                            'social_experience' => 'Social experience',
                                            'event_package' => 'Event package',
                                            'luxury_experience' => 'Luxury experience',
                                            'custom_experience' => 'Custom experience',
                                        ])
                                        ->required()
                                        ->live(),
                                    Select::make('status')
                                        ->options([
                                            'active' => 'Active (published)',
                                            'draft' => 'Draft',
                                            'archived' => 'Archived',
                                        ])
                                        ->required()
                                        ->default('draft'),
                                    TextInput::make('short_description')
                                        ->maxLength(255)
                                        ->columnSpanFull(),
                                    Textarea::make('description')
                                        ->rows(4)
                                        ->columnSpanFull(),
                                    FileUpload::make('cover_image')
                                        ->label('Cover image')
                                        ->image()
                                        ->disk('public')
                                        ->directory('packages')
                                        ->visibility('public')
                                        ->imageEditor()
                                        ->columnSpanFull(),
                                ]),
                        ]),
                    Tab::make('Pricing')
                        ->icon('heroicon-o-banknotes')
                        ->schema([
                            Section::make('Pricing model')
                                ->columns(2)
                                ->schema([
                                    Select::make('pricing_type')
                                        ->options([
                                            'fixed' => 'Fixed price',
                                            'per_person' => 'Per person',
                                            'per_unit' => 'Per unit',
                                            'starting_from' => 'Starting from',
                                            'custom_quote' => 'Custom quote (request quote)',
                                        ])
                                        ->required()
                                        ->live(),
                                    TextInput::make('base_price')
                                        ->label('Base price (ZMW)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->default(0)
                                        ->prefix('K'),
                                    TextInput::make('min_guests')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(100),
                                    TextInput::make('max_guests')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(100),
                                    TextInput::make('duration_minutes')
                                        ->label('Duration (minutes)')
                                        ->numeric()
                                        ->minValue(15)
                                        ->helperText('e.g. 180 for 3 hours'),
                                    TextInput::make('sort_order')
                                        ->numeric()
                                        ->default(0),
                                ]),
                        ]),
                    Tab::make('Booking rules')
                        ->icon('heroicon-o-calendar-days')
                        ->schema([
                            Section::make('What the customer must provide')
                                ->columns(2)
                                ->schema([
                                    Toggle::make('requires_guest_count')
                                        ->label('Requires guest count')
                                        ->default(true)
                                        ->inline(false),
                                    Toggle::make('requires_date_time')
                                        ->label('Requires date & time')
                                        ->inline(false),
                                    Select::make('location_mode')
                                        ->label('Where the experience happens')
                                        ->options([
                                            'at_customer' => 'At the customer (private address / delivery)',
                                            'at_venue' => 'At our venue (customer travels to us)',
                                        ])
                                        ->default('at_customer')
                                        ->live()
                                        ->required(),
                                    Toggle::make('requires_location')
                                        ->label('Requires customer address or area notes')
                                        ->inline(false)
                                        ->visible(fn ($get) => $get('location_mode') !== 'at_venue')
                                        ->helperText('Turn off only for venue-hosted packages.'),
                                    TextInput::make('venue_name')
                                        ->label('Venue name override')
                                        ->visible(fn ($get) => $get('location_mode') === 'at_venue')
                                        ->columnSpanFull(),
                                    TextInput::make('venue_address_line')
                                        ->label('Venue street address override')
                                        ->visible(fn ($get) => $get('location_mode') === 'at_venue')
                                        ->columnSpanFull(),
                                    Toggle::make('requires_chef')
                                        ->label('Requires chef')
                                        ->live()
                                        ->inline(false),
                                    Select::make('chef_selection_mode')
                                        ->label('Chef selection')
                                        ->options([
                                            'none' => 'No chef',
                                            'platform_assigns' => 'Owner assigns chef',
                                            'fixed' => 'Fixed chef on package',
                                        ])
                                        ->default('none')
                                        ->live()
                                        ->helperText('Customers never pick a chef. Use owner assigns, or lock a fixed chef on the package.'),
                                    Select::make('fixed_chef_id')
                                        ->label('Fixed chef')
                                        ->relationship('fixedChef', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->visible(fn ($get) => $get('chef_selection_mode') === 'fixed'),
                                ]),
                        ]),
                    Tab::make('Included items')
                        ->icon('heroicon-o-squares-plus')
                        ->schema([
                            Section::make('What is included')
                                ->description('Wines, menus, chef services, add-ons, or custom service lines shown on the package.')
                                ->schema([
                                    Repeater::make('items')
                                        ->relationship()
                                        ->orderColumn('sort_order')
                                        ->reorderable()
                                        ->defaultItems(0)
                                        ->columns(2)
                                        ->schema([
                                            Select::make('item_type')
                                                ->options([
                                                    'wine' => 'Wine',
                                                    'menu' => 'Menu',
                                                    'chef_service' => 'Chef service',
                                                    'addon' => 'Included add-on',
                                                    'service' => 'Custom service line',
                                                ])
                                                ->required()
                                                ->live(),
                                            Toggle::make('included')
                                                ->default(true)
                                                ->inline(false),
                                            Select::make('wine_id')
                                                ->label('Wine')
                                                ->relationship('wine', 'name')
                                                ->searchable()
                                                ->preload()
                                                ->visible(fn ($get) => $get('item_type') === 'wine'),
                                            Select::make('menu_id')
                                                ->label('Menu')
                                                ->relationship('menu', 'name')
                                                ->searchable()
                                                ->preload()
                                                ->visible(fn ($get) => $get('item_type') === 'menu'),
                                            Select::make('chef_id')
                                                ->label('Chef')
                                                ->relationship('chef', 'name')
                                                ->searchable()
                                                ->preload()
                                                ->visible(fn ($get) => $get('item_type') === 'chef_service'),
                                            Select::make('experience_addon_id')
                                                ->label('Add-on')
                                                ->relationship('experienceAddon', 'name')
                                                ->searchable()
                                                ->preload()
                                                ->visible(fn ($get) => $get('item_type') === 'addon'),
                                            TextInput::make('title')
                                                ->visible(fn ($get) => $get('item_type') === 'service')
                                                ->maxLength(120),
                                            Textarea::make('description')
                                                ->rows(2)
                                                ->columnSpanFull(),
                                            TextInput::make('quantity')
                                                ->numeric()
                                                ->default(1)
                                                ->minValue(1),
                                        ])
                                        ->addActionLabel('Add component')
                                        ->columnSpanFull(),
                                ]),
                        ]),
                    Tab::make('Menus & add-ons')
                        ->icon('heroicon-o-queue-list')
                        ->schema([
                            Section::make('Menu choices')
                                ->description('Menus the customer can pick when booking (e.g. Steak vs Italian).')
                                ->schema([
                                    Select::make('menus')
                                        ->relationship('menus', 'name')
                                        ->multiple()
                                        ->preload()
                                        ->searchable()
                                        ->columnSpanFull(),
                                ]),
                            Section::make('Optional add-ons')
                                ->description('Extras the customer can add at checkout (flowers, cake, etc.).')
                                ->schema([
                                    Repeater::make('addonLinks')
                                        ->schema([
                                            Select::make('experience_addon_id')
                                                ->label('Add-on')
                                                ->options(fn () => \App\Models\ExperienceAddon::query()->where('status', true)->orderBy('name')->pluck('name', 'id'))
                                                ->required()
                                                ->searchable(),
                                            TextInput::make('price_override')
                                                ->label('Price override (ZMW)')
                                                ->numeric()
                                                ->minValue(0)
                                                ->helperText('Leave empty to use catalogue price'),
                                            Toggle::make('is_available')
                                                ->label('Available')
                                                ->default(true),
                                        ])
                                        ->defaultItems(0)
                                        ->addActionLabel('Add optional add-on')
                                        ->columnSpanFull()
                                        ->dehydrated(false),
                                ]),
                        ]),
                ]),
        ]);
    }
}
