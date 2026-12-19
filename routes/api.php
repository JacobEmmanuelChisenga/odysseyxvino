<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Catalog\ReviewController;
use App\Http\Controllers\Api\V1\Catalog\WineController;
use App\Http\Controllers\Api\V1\Catalog\WishlistController;
use App\Http\Controllers\Api\V1\Chat\ChatController;
use App\Http\Controllers\Api\V1\Community\CommunityPostController;
use App\Http\Controllers\Api\V1\Community\InboxController;
use App\Http\Controllers\Api\V1\Commerce\BranchOrderController;
use App\Http\Controllers\Api\V1\Commerce\CartController;
use App\Http\Controllers\Api\V1\Commerce\CatalogExtrasController;
use App\Http\Controllers\Api\V1\Commerce\CheckoutController;
use App\Http\Controllers\Api\V1\Commerce\DeliveryEstimateController;
use App\Http\Controllers\Api\V1\Commerce\OrderController;
use App\Http\Controllers\Api\V1\Commerce\StockTransferController;
use App\Http\Controllers\Api\V1\Customers\AddressController;
use App\Http\Controllers\Api\V1\Customers\NotificationController;
use App\Http\Controllers\Api\V1\Customers\ProfileController;
use App\Http\Controllers\Api\V1\Customers\PushDeviceController;
use App\Http\Controllers\Api\V1\Experiences\ExperienceBookingController;
use App\Http\Controllers\Api\V1\Experiences\QuoteRequestController;
use App\Http\Controllers\Api\V1\Experiences\PackageController;
use App\Http\Controllers\Api\V1\Legal\LegalDocumentController;
use App\Http\Controllers\Api\V1\Payments\CollectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('otp/request', [AuthController::class, 'requestOtp']);
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('pin/reset/request', [AuthController::class, 'requestPinReset']);
        Route::post('pin/reset', [AuthController::class, 'resetPin']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::delete('account', [AuthController::class, 'destroyAccount']);
        });
    });

    Route::prefix('legal')->group(function () {
        Route::get('/', [LegalDocumentController::class, 'summary']);
        Route::get('{document}', [LegalDocumentController::class, 'show'])
            ->where('document', 'terms|privacy');
    });

    Route::get('categories', [WineController::class, 'categories']);
    Route::get('promotions', [CatalogExtrasController::class, 'promotions']);
    Route::get('delivery-zones', [CatalogExtrasController::class, 'deliveryZones']);
    Route::get('delivery-time-slots', [CatalogExtrasController::class, 'deliveryTimeSlots']);

    Route::prefix('wines')->group(function () {
        Route::get('/', [WineController::class, 'index']);
        Route::get('featured', [WineController::class, 'featured']);
        Route::get('top-rated', [WineController::class, 'topRated']);
        Route::get('{wine}', [WineController::class, 'show'])->whereNumber('wine');
        Route::get('{wine}/reviews', [ReviewController::class, 'index'])->whereNumber('wine');
    });

    Route::get('chat/rooms', [ChatController::class, 'rooms']);
    Route::get('chat/rooms/{room}/messages', [ChatController::class, 'messages'])->whereNumber('room');

    Route::prefix('community')->group(function () {
        Route::get('feed', [CommunityPostController::class, 'feed']);
        Route::get('posts/{post}', [CommunityPostController::class, 'show'])->whereNumber('post');
        Route::get('posts/{post}/comments', [CommunityPostController::class, 'comments'])->whereNumber('post');
        Route::get('users/{user}', [CommunityPostController::class, 'showUser'])->whereNumber('user');
    });

    Route::get('packages', [PackageController::class, 'index']);
    Route::get('packages/{package}', [PackageController::class, 'show'])->whereNumber('package');
    Route::post('packages/{package}/quote', [PackageController::class, 'quote'])->whereNumber('package');
    Route::get('chefs', [PackageController::class, 'chefs']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [ProfileController::class, 'show']);
        Route::patch('profile', [ProfileController::class, 'update']);

        Route::get('addresses', [AddressController::class, 'index']);
        Route::post('addresses', [AddressController::class, 'store']);
        Route::patch('addresses/{address}', [AddressController::class, 'update'])->whereNumber('address');
        Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address');
        Route::get('addresses/{address}/delivery-zone', [AddressController::class, 'deliveryZone'])->whereNumber('address');

        Route::get('cart', [CartController::class, 'show']);
        Route::post('cart/items', [CartController::class, 'storeItem']);
        Route::patch('cart/items/{cartItem}', [CartController::class, 'updateItem'])->whereNumber('cartItem');
        Route::delete('cart/items/{cartItem}', [CartController::class, 'destroyItem'])->whereNumber('cartItem');
        Route::delete('cart', [CartController::class, 'clear']);

        Route::post('delivery/estimate', [DeliveryEstimateController::class, 'store']);
        Route::post('checkout', [CheckoutController::class, 'store']);

        Route::get('branch/orders', [BranchOrderController::class, 'index']);
        Route::get('branch/orders/{order}', [BranchOrderController::class, 'show'])->whereNumber('order');
        Route::post('branch/orders/{order}/confirm', [BranchOrderController::class, 'confirm'])->whereNumber('order');
        Route::post('branch/orders/{order}/process', [BranchOrderController::class, 'process'])->whereNumber('order');
        Route::post('branch/orders/{order}/pack', [BranchOrderController::class, 'pack'])->whereNumber('order');
        Route::post('branch/orders/{order}/dispatch', [BranchOrderController::class, 'dispatch'])->whereNumber('order');

        Route::get('stock-transfers', [StockTransferController::class, 'index']);
        Route::post('stock-transfers', [StockTransferController::class, 'store']);
        Route::get('stock-transfers/{transfer}', [StockTransferController::class, 'show'])->whereNumber('transfer');
        Route::post('stock-transfers/{transfer}/submit', [StockTransferController::class, 'submit'])->whereNumber('transfer');
        Route::post('stock-transfers/{transfer}/approve', [StockTransferController::class, 'approve'])->whereNumber('transfer');
        Route::post('stock-transfers/{transfer}/dispatch', [StockTransferController::class, 'dispatch'])->whereNumber('transfer');
        Route::post('stock-transfers/{transfer}/receive', [StockTransferController::class, 'receive'])->whereNumber('transfer');
        Route::post('stock-transfers/{transfer}/cancel', [StockTransferController::class, 'cancel'])->whereNumber('transfer');

        Route::get('orders', [OrderController::class, 'index']);
        Route::get('orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order');
        Route::get('orders/{order}/delivery', [OrderController::class, 'delivery'])->whereNumber('order');

        Route::put('wines/{wine}/reviews', [ReviewController::class, 'upsert'])->whereNumber('wine');
        Route::delete('wines/{wine}/reviews', [ReviewController::class, 'destroy'])->whereNumber('wine');

        Route::post('chat/rooms/{room}/messages', [ChatController::class, 'storeMessage'])->whereNumber('room');
        Route::post('chat/messages/{message}/report', [ChatController::class, 'report'])->whereNumber('message');

        Route::prefix('community')->group(function () {
            Route::post('posts', [CommunityPostController::class, 'store']);
            Route::patch('posts/{post}', [CommunityPostController::class, 'update'])->whereNumber('post');
            Route::delete('posts/{post}', [CommunityPostController::class, 'destroy'])->whereNumber('post');
            Route::post('posts/{post}/like', [CommunityPostController::class, 'toggleLike'])->whereNumber('post');
            Route::post('posts/{post}/report', [CommunityPostController::class, 'report'])->whereNumber('post');
            Route::post('posts/{post}/comments', [CommunityPostController::class, 'storeComment'])->whereNumber('post');
            Route::patch('comments/{comment}', [CommunityPostController::class, 'updateComment'])->whereNumber('comment');
            Route::delete('comments/{comment}', [CommunityPostController::class, 'destroyComment'])->whereNumber('comment');
        });

        Route::prefix('inbox')->group(function () {
            Route::get('/', [InboxController::class, 'index']);
            Route::post('with/{user}', [InboxController::class, 'openWithUser'])->whereNumber('user');
            Route::get('{conversation}/messages', [InboxController::class, 'messages'])->whereNumber('conversation');
            Route::post('{conversation}/messages', [InboxController::class, 'storeMessage'])->whereNumber('conversation');
        });

        Route::post('push-devices', [PushDeviceController::class, 'store']);
        Route::delete('push-devices', [PushDeviceController::class, 'destroy']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);

        Route::prefix('wishlist')->group(function () {
            Route::get('/', [WishlistController::class, 'index']);
            Route::post('{wine}', [WishlistController::class, 'store'])->whereNumber('wine');
            Route::delete('{wine}', [WishlistController::class, 'destroy'])->whereNumber('wine');
        });

        Route::post('packages/{package}/bookings', [ExperienceBookingController::class, 'store'])->whereNumber('package');
        Route::post('packages/{package}/quote-requests', [QuoteRequestController::class, 'store'])->whereNumber('package');
        Route::get('experience-bookings', [ExperienceBookingController::class, 'index']);
        Route::get('experience-bookings/{booking}', [ExperienceBookingController::class, 'show'])->whereNumber('booking');
        Route::post('experience-bookings/{booking}/cancel', [ExperienceBookingController::class, 'cancel'])->whereNumber('booking');

        Route::prefix('payments/collections')->group(function () {
            Route::post('request', [CollectionController::class, 'request']);
            Route::get('{reference}/status', [CollectionController::class, 'status']);
            Route::post('{reference}/mock-resolve', [CollectionController::class, 'resolveMock']);
        });
    });

    Route::post('payments/lenco/webhook', [CollectionController::class, 'lencoWebhook']);
});
