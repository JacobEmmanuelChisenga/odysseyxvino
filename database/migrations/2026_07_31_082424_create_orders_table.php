<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('orders', function(Blueprint $table){

            $table->id();


            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();



            $table->string('order_number')
                  ->unique();



            /*
            Money breakdown
            */

            $table->decimal('subtotal',12,2);


            $table->decimal('discount',12,2)
                  ->default(0);



            $table->decimal('delivery_fee',12,2)
                  ->default(0);



            $table->decimal('vat_amount',12,2)
                  ->default(0);



            $table->decimal('total_amount',12,2);



            /*
            Payment status
            */

            $table->enum('payment_status',[

                'pending',
                'paid',
                'failed',
                'refunded'

            ])
            ->default('pending');



            /*
            Order lifecycle
            */

            $table->enum('order_status',[

                'pending',
                'confirmed',
                'processing',
                'packed',
                'dispatched',
                'delivered',
                'cancelled'

            ])
            ->default('pending');



            /*
            Delivery address snapshot
            */

            $table->text('delivery_address');



            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('orders');
    }

};