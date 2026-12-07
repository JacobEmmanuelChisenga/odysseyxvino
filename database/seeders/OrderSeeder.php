<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\WineVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $variants = WineVariant::query()->with('wine')->where('status', true)->take(4)->get();

        if ($variants->isEmpty()) {
            return;
        }

        $customer = User::query()->firstOrCreate(
            ['phone' => '260977888001'],
            [
                'name' => 'Demo Customer',
                'email' => 'customer@winedelivery.zm',
                'password' => 'password',
                'pin' => '1234',
                'user_type' => 'customer',
                'status' => true,
            ]
        );

        $orders = [
            [
                'status' => 'confirmed',
                'payment' => 'paid',
                'payment_provider_status' => 'SUCCESSFUL',
            ],
            [
                'status' => 'dispatched',
                'payment' => 'paid',
                'payment_provider_status' => 'SUCCESSFUL',
            ],
            [
                'status' => 'pending',
                'payment' => 'pending',
                'payment_provider_status' => 'PENDING',
            ],
        ];

        foreach ($orders as $index => $meta) {
            $selected = $variants->take(2);
            $subtotal = $selected->sum(fn ($variant) => (float) $variant->selling_price * 1);
            $delivery = 35;
            $vat = round($subtotal * 0.16, 2);
            $total = $subtotal + $delivery + $vat;

            $order = Order::query()->updateOrCreate(
                ['order_number' => 'WD-DEMO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'user_id' => $customer->id,
                    'subtotal' => $subtotal,
                    'discount' => 0,
                    'delivery_fee' => $delivery,
                    'vat_amount' => $vat,
                    'total_amount' => $total,
                    'payment_status' => $meta['payment'],
                    'order_status' => $meta['status'],
                    'delivery_address' => '123 Kabulonga Road, Lusaka',
                ]
            );

            $order->items()->delete();

            foreach ($selected as $variant) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'wine_variant_id' => $variant->id,
                    'quantity' => 1,
                    'unit_price' => $variant->selling_price,
                    'subtotal' => $variant->selling_price,
                ]);
            }

            Payment::query()->updateOrCreate(
                ['transaction_reference' => 'WD-DEMO-PAY-'.($index + 1)],
                [
                    'order_id' => $order->id,
                    'user_id' => $customer->id,
                    'payment_method' => 'mtn_momo',
                    'provider' => 'mtn_momo',
                    'phone' => $customer->phone,
                    'external_id' => (string) Str::uuid(),
                    'amount' => $total,
                    'currency' => 'ZMW',
                    'status' => $meta['payment'] === 'paid' ? 'successful' : 'pending',
                    'provider_status' => $meta['payment_provider_status'],
                    'payer_message' => 'Demo wine order',
                    'meta' => ['seed' => true, 'mock' => true],
                    'paid_at' => $meta['payment'] === 'paid' ? now()->subHours($index + 1) : null,
                ]
            );
        }
    }
}
