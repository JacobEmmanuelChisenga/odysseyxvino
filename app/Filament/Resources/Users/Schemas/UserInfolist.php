<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profile')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('phone')->copyable(),
                        TextEntry::make('email')->placeholder('—'),
                        TextEntry::make('user_type')->badge(),
                        TextEntry::make('role')->placeholder('—')->badge(),
                        TextEntry::make('assignedWarehouse.name')->label('Assigned warehouse')->placeholder('—'),
                        IconEntry::make('status')->label('Active')->boolean(),
                        TextEntry::make('pin_locked_until')
                            ->label('PIN locked until')
                            ->dateTime()
                            ->placeholder('Not locked'),
                        TextEntry::make('created_at')->since(),
                    ]),
            ]);
    }
}
