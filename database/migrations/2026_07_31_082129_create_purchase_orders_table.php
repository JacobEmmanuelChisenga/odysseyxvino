<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    public function up(): void
    {

        Schema::create('purchase_orders', function(Blueprint $table){

            $table->id();


            $table->foreignId('supplier_id')
                  ->constrained()
                  ->cascadeOnDelete();


            $table->string('order_number')
                  ->unique();



            $table->date('order_date');



            $table->enum('status',[

                'draft',
                'submitted',
                'approved',
                'received',
                'cancelled'

            ])->default('draft');



            $table->decimal('total_amount',12,2)
                  ->default(0);



            $table->timestamps();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }

};