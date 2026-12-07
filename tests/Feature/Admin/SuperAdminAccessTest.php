<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentRefundService;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_access_sensitive_resources(): void
    {
        $super = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'super_admin',
            'email' => 'super@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($super);

        $this->assertTrue(AdminAccess::isSuperAdmin());
        $this->assertTrue(UserResource::canAccess());
        $this->assertTrue(SettingResource::canAccess());
        $this->assertTrue(AuditLogResource::canAccess());
        $this->assertTrue(PaymentResource::canAccess());
    }

    public function test_regular_admin_cannot_access_super_only_resources(): void
    {
        $admin = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'admin',
            'email' => 'admin@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($admin);

        $this->assertTrue(AdminAccess::isAdmin());
        $this->assertFalse(AdminAccess::isSuperAdmin());
        $this->assertFalse(UserResource::canAccess());
        $this->assertFalse(SettingResource::canAccess());
        $this->assertFalse(AuditLogResource::canAccess());
        $this->assertTrue(PaymentResource::canAccess());
    }

    public function test_successful_payment_can_be_refunded(): void
    {
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'WD-TEST-001',
            'subtotal' => 100,
            'discount' => 0,
            'delivery_fee' => 0,
            'vat_amount' => 0,
            'total_amount' => 100,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'delivery_address' => '123 Cairo Road, Lusaka',
        ]);

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'payment_method' => 'mtn_momo',
            'provider' => 'mtn',
            'phone' => '260977000111',
            'transaction_reference' => 'PAY-TEST-REF-1',
            'external_id' => 'ext-1',
            'amount' => 100,
            'currency' => 'ZMW',
            'status' => 'successful',
            'paid_at' => now(),
        ]);

        $super = User::factory()->create([
            'user_type' => 'staff',
            'role' => 'super_admin',
            'email' => 'super2@winedelivery.zm',
            'status' => true,
        ]);

        $this->actingAs($super);

        $refunded = app(PaymentRefundService::class)->refund($payment, 'Customer cancelled', true);

        $this->assertSame('refunded', $refunded->status);
        $this->assertNotNull($refunded->refunded_at);
        $this->assertSame('Customer cancelled', $refunded->refund_reason);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'refunded',
            'order_status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payment.refunded',
            'auditable_id' => $payment->id,
        ]);
    }
}
