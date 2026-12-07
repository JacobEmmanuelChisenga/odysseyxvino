<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('delivery_drivers', function(Blueprint $table){

            $table->id();


            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();



            $table->string('vehicle_number')
                  ->nullable();



            $table->string('vehicle_type')
                  ->nullable();



            $table->enum('status',[

                'available',
                'busy',
                'inactive'

            ])
            ->default('available');


            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('delivery_drivers');
    }

};