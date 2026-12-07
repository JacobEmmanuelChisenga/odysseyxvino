<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Override')
                ->description('Use carefully. Prefer the Refund action for successful MoMo payments.')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'successful' => 'Successful',
                            'failed' => 'Failed',
                            'refunded' => 'Refunded',
                        ])
                        ->required(),
                    TextInput::make('provider_status')->maxLength(80),
                    TextInput::make('refund_reason')->maxLength(255)->columnSpanFull(),
                ]),
        ]);
    }
}
