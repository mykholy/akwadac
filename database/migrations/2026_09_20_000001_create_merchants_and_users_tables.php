<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('status')->default('active'); // active, suspended
            $table->boolean('is_demo')->default(false);
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('merchant_users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('password');
            $table->string('role')->default('owner'); // owner, staff
            $table->string('pin_hash')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['merchant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_users');
        Schema::dropIfExists('merchants');
    }
};
