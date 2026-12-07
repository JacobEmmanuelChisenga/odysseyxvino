<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('stock_movements', function(Blueprint $table){

            $table->id();


            $table->foreignId('warehouse_id')
                  ->constrained()
                  ->cascadeOnDelete();


            $table->foreignId('wine_variant_id')
                  ->constrained()
                  ->cascadeOnDelete();



            $table->enum('type',[

                'purchase',
                'sale',
                'return',
                'damage',
                'adjustment',
                'transfer'

            ]);



            $table->integer('quantity');



            /*
            Example:
            PurchaseOrder
            Order
            Return
            */

            $table->string('reference_type')
                  ->nullable();


            $table->unsignedBigInteger('reference_id')
                  ->nullable();



            $table->foreignId('created_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();



            $table->text('notes')
                  ->nullable();



            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }

};