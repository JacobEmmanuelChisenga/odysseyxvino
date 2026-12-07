<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {

            $table->id();

            $table->string('name');

            $table->string('email')
                  ->nullable()
                  ->unique();

            $table->string('phone')
                  ->unique();

            $table->timestamp('email_verified_at')
                  ->nullable();

            $table->string('password')
                  ->nullable();

            $table->string('pin')
                  ->nullable();

            $table->unsignedTinyInteger('failed_pin_attempts')
                  ->default(0);

            $table->timestamp('pin_locked_until')
                  ->nullable();

            /*
             |--------------------------------------------------------------------------
             | User Type
             |--------------------------------------------------------------------------
             |
             | customer:
             | buys wine online
             |
             | staff:
             | company employees
             |
             */

            $table->enum('user_type', [
                'customer',
                'staff'
            ])->default('customer');


            /*
             |--------------------------------------------------------------------------
             | Staff Role
             |--------------------------------------------------------------------------
             */

            $table->string('role', 50)->nullable();


            $table->boolean('status')
                  ->default(true);


            $table->rememberToken();

            $table->timestamps();

        });


        Schema::create('password_reset_tokens', function (Blueprint $table) {

            $table->string('email')
                  ->primary();

            $table->string('token');

            $table->timestamp('created_at')
                  ->nullable();

        });


        Schema::create('sessions', function (Blueprint $table) {

            $table->string('id')
                  ->primary();

            $table->foreignId('user_id')
                  ->nullable()
                  ->index();

            $table->string('ip_address',45)
                  ->nullable();

            $table->text('user_agent')
                  ->nullable();

            $table->longText('payload');

            $table->integer('last_activity')
                  ->index();

        });

    }


    public function down(): void
    {
        Schema::dropIfExists('sessions');

        Schema::dropIfExists('password_reset_tokens');

        Schema::dropIfExists('users');
    }
};