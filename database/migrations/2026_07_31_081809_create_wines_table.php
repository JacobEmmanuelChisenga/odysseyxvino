<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('wines', function(Blueprint $table){

            $table->id();


            $table->foreignId('brand_id')
                  ->constrained()
                  ->cascadeOnDelete();


            $table->foreignId('category_id')
                  ->constrained()
                  ->cascadeOnDelete();


            $table->foreignId('region_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();



            $table->string('name');


            $table->text('description')
                  ->nullable();


            $table->decimal('alcohol_percentage',5,2)
                  ->nullable();


            $table->string('body')
                  ->nullable();


            $table->string('sweetness')
                  ->nullable();



            $table->text('tasting_notes')
                  ->nullable();


            $table->text('food_pairing')
                  ->nullable();



            $table->boolean('status')
                  ->default(true);


            $table->timestamps();


        });

    }


    public function down(): void
    {
        Schema::dropIfExists('wines');
    }

};