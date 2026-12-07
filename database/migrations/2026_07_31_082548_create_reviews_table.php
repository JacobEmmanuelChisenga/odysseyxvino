<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('reviews', function(Blueprint $table){

            $table->id();


            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();



            $table->foreignId('wine_id')
                  ->constrained()
                  ->cascadeOnDelete();



            $table->integer('rating');


            $table->text('comment')
                  ->nullable();



            $table->boolean('status')
                  ->default(true);



            $table->timestamps();



            $table->unique([
                'user_id',
                'wine_id'
            ]);

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }

};