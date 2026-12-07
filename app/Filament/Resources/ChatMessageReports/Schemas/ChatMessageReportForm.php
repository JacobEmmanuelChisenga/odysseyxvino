<?php

namespace App\Filament\Resources\ChatMessageReports\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChatMessageReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Moderation')
                ->schema([
                    Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'reviewed' => 'Reviewed',
                            'dismissed' => 'Dismissed',
                            'actioned' => 'Actioned',
                        ])
                        ->required(),
                    Textarea::make('reason')
                        ->disabled()
                        ->dehydrated(false)
                        ->rows(3),
                ]),
        ]);
    }
}
