<?php

namespace App\Filament\Resources\StockTransfers;

use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Dispatch\StockTransferService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class StockTransferActions
{
    /**
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            Action::make('submit')
                ->label('Submit for approval')
                ->color('info')
                ->visible(fn (StockTransfer $record): bool => app(StockTransferService::class)->canSubmit(self::staff(), $record))
                ->requiresConfirmation()
                ->action(fn (StockTransfer $record) => self::run($record, fn ($service, $user) => $service->submit($user, $record))),
            Action::make('approve')
                ->label('Approve')
                ->color('success')
                ->visible(fn (StockTransfer $record): bool => app(StockTransferService::class)->canApprove(self::staff(), $record))
                ->requiresConfirmation()
                ->modalDescription('Approval reserves the bottles at the sending warehouse.')
                ->action(fn (StockTransfer $record) => self::run($record, fn ($service, $user) => $service->approve($user, $record))),
            Action::make('dispatchTransfer')
                ->label('Confirm dispatch')
                ->color('warning')
                ->visible(fn (StockTransfer $record): bool => app(StockTransferService::class)->canDispatch(self::staff(), $record))
                ->form(fn (StockTransfer $record): array => $record->items->map(fn ($item) => TextInput::make('dispatched_'.$item->id)
                    ->label(($item->wineVariant?->label ?? 'Wine').' · requested '.$item->quantity_requested)
                    ->numeric()
                    ->required()
                    ->default($item->quantity_requested)
                    ->minValue(0)
                    ->maxValue($item->quantity_requested)
                )->all())
                ->action(function (StockTransfer $record, array $data): void {
                    $lines = $record->items->map(fn ($item) => [
                        'id' => $item->id,
                        'quantity_dispatched' => (int) ($data['dispatched_'.$item->id] ?? 0),
                    ])->all();

                    self::run($record, fn ($service, $user) => $service->dispatch($user, $record, $lines));
                }),
            Action::make('receiveTransfer')
                ->label('Confirm receipt')
                ->color('success')
                ->visible(fn (StockTransfer $record): bool => app(StockTransferService::class)->canReceive(self::staff(), $record))
                ->form(function (StockTransfer $record): array {
                    $fields = [];
                    foreach ($record->items as $item) {
                        $label = $item->wineVariant?->label ?? 'Wine';
                        $fields[] = TextInput::make('received_'.$item->id)
                            ->label($label.' · dispatched '.$item->quantity_dispatched)
                            ->numeric()
                            ->required()
                            ->default($item->quantity_dispatched)
                            ->minValue(0)
                            ->maxValue($item->quantity_dispatched);
                        $fields[] = Select::make('reason_'.$item->id)
                            ->label('If short, what happened?')
                            ->options([
                                'missing' => 'Missing',
                                'damaged' => 'Damaged',
                            ])
                            ->native(false);
                    }

                    return $fields;
                })
                ->action(function (StockTransfer $record, array $data): void {
                    $lines = $record->items->map(fn ($item) => [
                        'id' => $item->id,
                        'quantity_received' => (int) ($data['received_'.$item->id] ?? 0),
                        'discrepancy_reason' => $data['reason_'.$item->id] ?? null,
                    ])->all();

                    self::run($record, fn ($service, $user) => $service->receive($user, $record, $lines));
                }),
            Action::make('cancelTransfer')
                ->label('Cancel')
                ->color('danger')
                ->visible(fn (StockTransfer $record): bool => app(StockTransferService::class)->canCancel(self::staff(), $record))
                ->requiresConfirmation()
                ->modalDescription('Cancellation is only possible before the stock leaves the sending warehouse.')
                ->action(fn (StockTransfer $record) => self::run($record, fn ($service, $user) => $service->cancel($user, $record))),
        ];
    }

    private static function staff(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    private static function run(StockTransfer $record, callable $callback): void
    {
        try {
            $callback(app(StockTransferService::class), self::staff());
            Notification::make()->title('Transfer updated')->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title(collect($exception->errors())->flatten()->first() ?: 'Could not update this transfer')
                ->danger()
                ->send();
        }
    }
}
