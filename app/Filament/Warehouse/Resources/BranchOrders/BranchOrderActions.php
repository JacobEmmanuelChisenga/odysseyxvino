<?php

namespace App\Filament\Warehouse\Resources\BranchOrders;

use App\Models\Order;
use App\Services\Dispatch\BranchOrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class BranchOrderActions
{
    /**
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            self::transition('confirm', 'confirmed', 'Accept order', 'info', fn (Order $record): bool => $record->order_status === 'pending' && $record->payment_status === 'paid'),
            self::transition('process', 'processing', 'Start processing', 'info', fn (Order $record): bool => $record->order_status === 'confirmed'),
            self::transition('pack', 'packed', 'Mark packed', 'warning', fn (Order $record): bool => $record->order_status === 'processing'),
            self::transition('dispatchOrder', 'dispatched', 'Dispatch', 'success', fn (Order $record): bool => $record->order_status === 'packed'),
        ];
    }

    private static function transition(string $name, string $to, string $label, string $color, callable $visible): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->visible($visible)
            ->requiresConfirmation()
            ->action(function (Order $record) use ($to, $label): void {
                try {
                    app(BranchOrderService::class)->transition(auth()->user(), $record, $to);
                    Notification::make()->title($label)->success()->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(collect($exception->errors())->flatten()->first() ?: 'Could not update this order')
                        ->danger()
                        ->send();
                }
            });
    }
}
