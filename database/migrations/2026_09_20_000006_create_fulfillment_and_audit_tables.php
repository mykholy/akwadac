<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_codes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->text('code_encrypted');
            $table->text('serial_encrypted')->nullable();
            $table->timestamp('expiry_at')->nullable();
            $table->timestamp('revealed_at')->nullable();
            $table->foreignUlid('first_revealed_by')->nullable()->constrained('merchant_users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('code_reveal_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUlid('merchant_user_id')->constrained('merchant_users')->cascadeOnDelete();
            $table->string('action'); // first_reveal, re_reveal, copy, print, reprint
            $table->jsonb('device_metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'action']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('actor_type');
            $table->string('actor_id');
            $table->foreignUlid('merchant_id')->nullable()->constrained('merchants')->nullOnDelete();
            $table->string('event');
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['actor_type', 'actor_id']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('merchant_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('code_reveal_logs');
        Schema::dropIfExists('voucher_codes');
    }
};
