<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Warehouse;
use App\Support\AdminAccess;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('phone')
                            ->tel()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        TextInput::make('email')
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->maxLength(150),
                        Select::make('user_type')
                            ->options([
                                'customer' => 'Customer',
                                'staff' => 'Staff',
                            ])
                            ->required()
                            ->live()
                            ->default('staff')
                            ->disabled(fn (): bool => ! AdminAccess::can('system.users'))
                            ->dehydrated(),
                        Select::make('role')
                            ->options([
                                'super_admin' => 'Super Admin',
                                'admin' => 'Admin',
                                'operations' => 'Operations Manager',
                                'store_staff' => 'Store Staff',
                                'warehouse' => 'Warehouse',
                                'finance' => 'Finance',
                                'experience_coordinator' => 'Experience Coordinator',
                                'moderator' => 'Community Moderator',
                                'driver' => 'Driver',
                                'delivery' => 'Driver (legacy)',
                                'chef' => 'Chef',
                            ])
                            ->helperText('Drivers and chefs get a restricted portal: assigned deliveries or bookings only.')
                            ->nullable()
                            ->visible(fn ($get): bool => $get('user_type') === 'staff' && AdminAccess::can('system.users'))
                            ->required(fn ($get): bool => $get('user_type') === 'staff' && AdminAccess::can('system.users')),
                        Select::make('warehouse_id')
                            ->label('Assigned warehouse')
                            ->options(fn (): array => Warehouse::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->helperText('Warehouse staff only fulfil orders for this branch. A branch manager is also set on the warehouse record.')
                            ->visible(fn ($get): bool => $get('user_type') === 'staff' && $get('role') === 'warehouse'),
                        Toggle::make('status')
                            ->label('Active')
                            ->default(true)
                            ->inline(false)
                            ->required(),
                    ]),
                Section::make('Credentials')
                    ->description('Staff need email + password for the admin portal. Customers use phone OTP + PIN in the app.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->maxLength(255),
                        TextInput::make('pin')
                            ->label('App PIN')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->length(4)
                            ->numeric()
                            ->helperText('Optional 4-digit PIN for mobile login.'),
                    ]),
            ]);
    }
}
