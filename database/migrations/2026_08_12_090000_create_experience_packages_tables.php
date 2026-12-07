<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('starter')->nullable();
            $table->text('main_course')->nullable();
            $table->text('dessert')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('chefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('bio')->nullable();
            $table->string('photo')->nullable();
            $table->decimal('rating', 3, 2)->nullable();
            $table->enum('status', ['available', 'busy', 'inactive'])->default('available');
            $table->timestamps();
        });

        Schema::create('experience_addons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('short_description')->nullable();
            $table->text('description')->nullable();
            $table->enum('package_type', [
                'wine_package',
                'food_package',
                'chef_experience',
                'wine_chef_experience',
                'event_package',
                'custom_experience',
            ]);
            $table->enum('pricing_type', [
                'fixed',
                'per_person',
                'per_unit',
                'starting_from',
                'custom_quote',
            ]);
            $table->decimal('base_price', 12, 2)->default(0);
            $table->unsignedTinyInteger('min_guests')->nullable();
            $table->unsignedTinyInteger('max_guests')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('cover_image')->nullable();
            $table->enum('status', ['active', 'draft', 'archived'])->default('draft');
            $table->boolean('requires_chef')->default(false);
            $table->boolean('requires_date_time')->default(false);
            $table->boolean('requires_location')->default(false);
            $table->boolean('requires_guest_count')->default(true);
            $table->enum('chef_selection_mode', [
                'none',
                'platform_assigns',
                'customer_chooses',
                'fixed',
            ])->default('none');
            $table->foreignId('fixed_chef_id')->nullable()->constrained('chefs')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->enum('item_type', ['wine', 'menu', 'chef_service', 'addon', 'service']);
            $table->foreignId('wine_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('experience_addon_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('chef_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->boolean('included')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_addon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('experience_addon_id')->constrained()->cascadeOnDelete();
            $table->decimal('price_override', 10, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->unique(['package_id', 'experience_addon_id']);
        });

        Schema::create('package_menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['package_id', 'menu_id']);
        });

        Schema::create('experience_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chef_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->date('booking_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedTinyInteger('guests')->default(1);
            $table->text('location_notes')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('addons_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('pricing_type_snapshot');
            $table->decimal('base_price_snapshot', 12, 2);
            $table->decimal('price_per_person_snapshot', 12, 2)->nullable();
            $table->string('package_name_snapshot');
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->enum('status', [
                'pending',
                'paid',
                'awaiting_chef',
                'confirmed',
                'preparing',
                'on_the_way',
                'arrived',
                'in_progress',
                'completed',
                'cancelled',
            ])->default('pending');
            $table->text('customer_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('experience_booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experience_booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('experience_addon_id')->constrained()->cascadeOnDelete();
            $table->string('name_snapshot');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('price_snapshot', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experience_booking_addons');
        Schema::dropIfExists('experience_bookings');
        Schema::dropIfExists('package_menu');
        Schema::dropIfExists('package_addon');
        Schema::dropIfExists('package_items');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('experience_addons');
        Schema::dropIfExists('chefs');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('package_categories');
    }
};
