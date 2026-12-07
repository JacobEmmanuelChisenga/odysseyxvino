<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('customer_profiles', function(Blueprint $table){

            $table->id();


            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();


            /*
             |--------------------------------------------------------------------------
             | Alcohol compliance
             |--------------------------------------------------------------------------
             */

            $table->date('date_of_birth')
                  ->nullable();


            $table->boolean('age_verified')
                  ->default(false);


            $table->string('chat_nickname')
                  ->nullable()
                  ->unique();


            /*
             |--------------------------------------------------------------------------
             | Marketing
             |--------------------------------------------------------------------------
             */

            $table->boolean('marketing_consent')
                  ->default(false);


            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
    }

};