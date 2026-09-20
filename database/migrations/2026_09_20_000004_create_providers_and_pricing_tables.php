<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('environment')->default('demo'); // demo, production
            $table->boolean('active')->default(true);
            $table->integer('manual_priority')->default(0);
            $table->jsonb('config')->nullable();
            $table->timestamps();

            $table->index(['active', 'environment']);
        });

        Schema::create('provider_products', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->foreignUlid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('provider_sku');
            $table->decimal('provider_cost', 20, 6);
            $table->char('cost_currency', 3)->default('EGP');
            $table->boolean('available')->default(true);
            $table->jsonb('provider_metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_sku']);
            $table->unique(['provider_id', 'product_id']);
            $table->index(['product_id', 'available']);
        });

        Schema::create('provider_health_metrics', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->decimal('success_rate_rolling', 8, 5)->default(1.00000);
            $table->integer('latency_ms_p50')->default(150);
            $table->integer('latency_ms_p95')->default(400);
            $table->decimal('balance_snapshot', 20, 6)->nullable();
            $table->string('circuit_state')->default('closed'); // closed, open, half_open
            $table->timestamp('calculated_at')->useCurrent();
            $table->timestamps();

            $table->index(['provider_id', 'calculated_at']);
        });

        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignUlid('merchant_id')->nullable()->constrained('merchants')->nullOnDelete();
            $table->string('markup_type')->default('percentage'); // fixed, percentage
            $table->decimal('markup_value', 20, 6);
            $table->decimal('suggested_retail_markup', 20, 6)->nullable();
            $table->integer('priority')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['active', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('provider_health_metrics');
        Schema::dropIfExists('provider_products');
        Schema::dropIfExists('providers');
    }
};
