<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('deliveries', function(Blueprint $table){

            $table->id();


            $table->foreignId('order_id')
                  ->constrained()
                  ->cascadeOnDelete();



            $table->foreignId('delivery_driver_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();



            $table->enum('status',[

                'pending',
                'assigned',
                'picked_up',
                'in_transit',
                'delivered',
                'failed'

            ])
            ->default('pending');



            $table->timestamp('assigned_at')
                  ->nullable();



            $table->timestamp('delivered_at')
                  ->nullable();



            $table->text('delivery_notes')
                  ->nullable();



            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }

};