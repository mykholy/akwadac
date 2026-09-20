<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('order_number')->unique();
            $table->foreignUlid('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignUlid('merchant_user_id')->constrained('merchant_users')->cascadeOnDelete();
            $table->foreignUlid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('status'); // CREATED, BALANCE_RESERVED, ROUTING, PROCESSING, PENDING, UNKNOWN, SUCCESS, FAILED, REFUNDED, RECONCILED
            $table->string('product_type'); // voucher, direct_topup
            $table->decimal('merchant_cost', 20, 6);
            $table->char('currency', 3)->default('EGP');
            $table->jsonb('input_payload')->nullable();
            $table->string('idempotency_key');
            $table->foreignUlid('selected_provider_id')->nullable()->constrained('providers')->nullOnDelete();
            $table->string('provider_reference')->nullable();
            $table->boolean('is_demo')->default(true);
            $table->timestamps();
            $table->timestamp('completed_at')->nullable();

            $table->unique(['merchant_id', 'idempotency_key']);
            $table->index(['merchant_id', 'created_at']);
            $table->index('status');
            $table->index('product_id');
            $table->index('selected_provider_id');
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });

        Schema::create('provider_attempts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUlid('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->integer('attempt_number');
            $table->string('status'); // created, sent, success, pending, unknown, failed, reconciled
            $table->string('provider_reference')->nullable();
            $table->string('request_fingerprint');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('finished_at')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message_sanitized')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'attempt_number']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_attempts');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('orders');
    }
};
