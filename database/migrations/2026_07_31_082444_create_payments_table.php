<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('payments', function(Blueprint $table){

            $table->id();


            $table->foreignId('order_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();


            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();


            $table->enum('payment_method',[

                'mtn_momo',
                'airtel_money',
                'card',
                'bank_transfer',
                'cash'

            ]);



            $table->string('provider')
                  ->nullable();


            $table->string('phone', 20)
                  ->nullable();


            $table->string('transaction_reference')
                  ->nullable();


            $table->uuid('external_id')
                  ->nullable()
                  ->unique();


            $table->decimal('amount',12,2);


            $table->string('currency', 3)
                  ->default('ZMW');


            $table->enum('status',[

                'pending',
                'successful',
                'failed'

            ])
            ->default('pending');


            $table->string('provider_status')
                  ->nullable();


            $table->string('payer_message')
                  ->nullable();


            $table->json('meta')
                  ->nullable();


            $table->timestamp('paid_at')
                  ->nullable();


            $table->timestamp('failed_at')
                  ->nullable();


            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('payments');
    }

};