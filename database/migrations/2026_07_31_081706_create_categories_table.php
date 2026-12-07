<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('categories', function (Blueprint $table) {

            $table->id();


            /*
             |--------------------------------------------------------------------------
             | Allows parent-child categories
             |--------------------------------------------------------------------------
             */

            $table->foreignId('parent_id')
                  ->nullable()
                  ->constrained('categories')
                  ->cascadeOnDelete();


            $table->string('name');

            $table->text('description')
                  ->nullable();


            $table->string('image')
                  ->nullable();


            $table->boolean('status')
                  ->default(true);


            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('categories');
    }

};