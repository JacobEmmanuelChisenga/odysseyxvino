<?php

namespace App\Filament\Resources\Wines\Schemas;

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

class WineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Wine')
                    ->persistTabInQueryString()
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Details')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Section::make('Product identity')
                                    ->description('What customers see in the catalog and product screen.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        Select::make('brand_id')
                                            ->label('Brand')
                                            ->relationship('brand', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->required()
                                            ->createOptionForm([
                                                TextInput::make('name')->required()->maxLength(150),
                                                Toggle::make('status')->default(true),
                                            ]),
                                        Select::make('category_id')
                                            ->label('Category')
                                            ->relationship('category', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->required()
                                            ->createOptionForm([
                                                TextInput::make('name')->required()->maxLength(120),
                                                Toggle::make('status')->default(true),
                                            ]),
                                        Select::make('region_id')
                                            ->label('Region')
                                            ->relationship('region', 'name')
                                            ->searchable()
                                            ->preload(),
                                        TextInput::make('alcohol_percentage')
                                            ->label('ABV')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->step(0.1)
                                            ->suffix('%'),
                                        Select::make('body')
                                            ->options([
                                                'light' => 'Light',
                                                'medium' => 'Medium',
                                                'full' => 'Full',
                                            ]),
                                        Select::make('sweetness')
                                            ->options([
                                                'dry' => 'Dry',
                                                'off-dry' => 'Off-dry',
                                                'semi-sweet' => 'Semi-sweet',
                                                'sweet' => 'Sweet',
                                                'brut' => 'Brut',
                                            ]),
                                        Toggle::make('status')
                                            ->label('Active in catalog')
                                            ->helperText('Inactive wines are hidden from the mobile app.')
                                            ->default(true)
                                            ->inline(false)
                                            ->required(),
                                        Toggle::make('is_featured')
                                            ->label('Featured on home')
                                            ->helperText('Shown in the featured strip on the home screen.')
                                            ->default(false)
                                            ->inline(false),
                                    ]),
                                Section::make('Story & pairings')
                                    ->collapsed(false)
                                    ->schema([
                                        Textarea::make('description')
                                            ->rows(4)
                                            ->columnSpanFull(),
                                        Textarea::make('tasting_notes')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        Textarea::make('food_pairing')
                                            ->label('Food pairings')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Variants & stock')
                            ->icon('heroicon-o-cube')
                            ->schema([
                                Section::make('SKUs & pricing (ZMW)')
                                    ->description('Each variant is a sellable unit with its own price and stock.')
                                    ->schema([
                                        Repeater::make('variants')
                                            ->relationship()
                                            ->defaultItems(1)
                                            ->minItems(1)
                                            ->columns(3)
                                            ->schema([
                                                TextInput::make('sku')
                                                    ->label('SKU')
                                                    ->required()
                                                    ->maxLength(100)
                                                    ->unique(table: 'wine_variants', column: 'sku', ignoreRecord: true)
                                                    ->distinct()
                                                    ->validationAttribute('SKU'),
                                                TextInput::make('barcode')
                                                    ->maxLength(100)
                                                    ->unique(table: 'wine_variants', column: 'barcode', ignoreRecord: true)
                                                    ->distinct()
                                                    ->nullable(),
                                                TextInput::make('vintage')
                                                    ->maxLength(20),
                                                TextInput::make('volume_ml')
                                                    ->label('Volume (ml)')
                                                    ->numeric()
                                                    ->default(750)
                                                    ->required(),
                                                Select::make('packaging_type')
                                                    ->options([
                                                        'bottle' => 'Bottle',
                                                        'box' => 'Box',
                                                        'magnum' => 'Magnum',
                                                    ])
                                                    ->default('bottle')
                                                    ->required(),
                                                TextInput::make('cost_price')
                                                    ->label('Cost')
                                                    ->numeric()
                                                    ->prefix('K')
                                                    ->step(0.01)
                                                    ->required(),
                                                TextInput::make('selling_price')
                                                    ->label('Selling price')
                                                    ->numeric()
                                                    ->prefix('K')
                                                    ->helperText('Displayed to customers in ZMW')
                                                    ->step(0.01)
                                                    ->required(),
                                                TextInput::make('stock_quantity')
                                                    ->label('Stock qty')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->required(),
                                                Toggle::make('status')
                                                    ->label('Active')
                                                    ->default(true),
                                            ])
                                            ->collapsible()
                                            ->cloneable()
                                            ->itemLabel(fn (array $state): ?string => filled($state['sku'] ?? null)
                                                ? ($state['sku'].' · K '.number_format((float) ($state['selling_price'] ?? 0), 2))
                                                : 'New variant')
                                            ->addActionLabel('Add variant')
                                            ->deleteAction(
                                                fn ($action) => $action->requiresConfirmation()
                                            ),
                                    ]),
                            ]),
                        Tab::make('Gallery')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Product images')
                                    ->description('Upload and order gallery images. One should be marked primary.')
                                    ->schema([
                                        Repeater::make('images')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->columns(3)
                                            ->orderColumn('sort_order')
                                            ->reorderable()
                                            ->schema([
                                                FileUpload::make('image_path')
                                                    ->label('Image')
                                                    ->image()
                                                    ->disk('public')
                                                    ->directory('wines')
                                                    ->visibility('public')
                                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                                    ->maxSize(10240)
                                                    ->imageEditor()
                                                    ->imagePreviewHeight('160')
                                                    ->required()
                                                    ->columnSpan(2)
                                                    ->helperText('JPG, PNG, or WebP up to 10MB.'),
                                                Toggle::make('is_primary')
                                                    ->label('Primary')
                                                    ->helperText('Catalog card image')
                                                    ->default(false)
                                                    ->inline(false),
                                            ])
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => ($state['is_primary'] ?? false)
                                                ? 'Primary image'
                                                : 'Gallery image')
                                            ->addActionLabel('Add image'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
