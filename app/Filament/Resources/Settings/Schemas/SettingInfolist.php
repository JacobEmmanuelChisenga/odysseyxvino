<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SettingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('key')->copyable(),
                TextEntry::make('type')->badge(),
                TextEntry::make('value')->columnSpanFull()->placeholder('—'),
                TextEntry::make('updated_at')->since(),
            ]),
        ]);
    }
}
