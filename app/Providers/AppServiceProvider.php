<?php

namespace App\Providers;

use App\Events\ConversationMessageSent;
use App\Listeners\NotifyInboxParticipants;
use App\Contracts\OtpSender;
use App\Contracts\Payments\CollectionGateway;
use App\Models\ChatMute;
use App\Models\ChatRoom;
use App\Models\Delivery;
use App\Models\DeliveryDriver;
use App\Models\DeliveryZone;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use App\Observers\AuditableObserver;
use App\Observers\OrderObserver;
use App\Http\Responses\StaffLoginResponse;
use App\Services\Payments\Lenco\LencoCollectionGateway;
use App\Services\Payments\Lenco\MockLencoCollectionGateway;
use App\Services\Sms\LogOtpSender;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OtpSender::class, function () {
            return match (config('wine.otp.driver', 'log')) {
                default => new LogOtpSender,
            };
        });

        $this->app->bind(CollectionGateway::class, function () {
            if (config('lenco.mock_mode')) {
                return new MockLencoCollectionGateway;
            }

            return new LencoCollectionGateway;
        });

        $this->app->bind(LoginResponseContract::class, StaffLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $observer = AuditableObserver::class;

        foreach ([
            User::class,
            Payment::class,
            Setting::class,
            Promotion::class,
            Delivery::class,
            DeliveryDriver::class,
            DeliveryZone::class,
            Warehouse::class,
            Inventory::class,
            ChatRoom::class,
            ChatMute::class,
        ] as $model) {
            $model::observe($observer);
        }

        User::observe(\App\Observers\StaffUserObserver::class);
        User::observe(\App\Observers\GuardsUserRoleObserver::class);
        Order::observe(OrderObserver::class);

        Event::listen(ConversationMessageSent::class, NotifyInboxParticipants::class);

        // Local LAN IPs change between networks; serve /storage URLs from the host the client actually used.
        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => request()->getSchemeAndHttpHost().'/storage']);
        }
    }
}
