<?php

namespace App\Filament\Resources\Packages\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PackageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Preview')
                ->columns(2)
                ->schema([
                    ImageEntry::make('cover_image')->disk('public')->columnSpanFull(),
                    TextEntry::make('name')->size('lg')->weight('bold'),
                    TextEntry::make('category.name')->label('Category'),
                    TextEntry::make('package_type')->badge(),
                    TextEntry::make('display_price')
                        ->label('Price')
                        ->state(fn ($record) => app(\App\Services\Experiences\PackagePricingService::class)->displayPrice($record)),
                    TextEntry::make('short_description')->columnSpanFull(),
                    TextEntry::make('description')->columnSpanFull()->prose(),
                    TextEntry::make('min_guests')->label('Min guests'),
                    TextEntry::make('max_guests')->label('Max guests'),
                    TextEntry::make('duration_minutes')->label('Duration (min)'),
                    IconEntry::make('requires_chef')->boolean(),
                    IconEntry::make('requires_date_time')->boolean(),
                    IconEntry::make('requires_location')->boolean(),
                ]),
            Section::make('Included')
                ->schema([
                    RepeatableEntry::make('items')
                        ->schema([
                            TextEntry::make('label')->label('Item'),
                            TextEntry::make('quantity'),
                            IconEntry::make('included')->boolean(),
                        ])
                        ->columnSpanFull(),
                ]),
            Section::make('Optional add-ons')
                ->schema([
                    RepeatableEntry::make('experienceAddons')
                        ->schema([
                            TextEntry::make('name'),
                            TextEntry::make('pivot.price_override')
                                ->label('Override')
                                ->money('ZMW')
                                ->placeholder('Catalog price'),
                        ])
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
