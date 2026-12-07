<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('wine_variants', function(Blueprint $table){

            $table->id();


            $table->foreignId('wine_id')
                  ->constrained()
                  ->cascadeOnDelete();



            $table->string('sku')
                  ->unique();


            $table->string('barcode')
                  ->nullable()
                  ->unique();



            $table->string('vintage')
                  ->nullable();



            $table->integer('volume_ml')
                  ->nullable();



            $table->string('packaging_type')
                  ->default('bottle');



            $table->decimal('cost_price',10,2);


            $table->decimal('selling_price',10,2);



            $table->boolean('status')
                  ->default(true);



            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('wine_variants');
    }

};