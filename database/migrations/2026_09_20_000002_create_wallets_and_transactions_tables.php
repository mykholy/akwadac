<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('merchant_id')->unique()->constrained('merchants')->cascadeOnDelete();
            $table->char('currency', 3)->default('EGP');
            $table->decimal('available_balance', 20, 6)->default(0);
            $table->decimal('reserved_balance', 20, 6)->default(0);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT check_available_balance_non_negative CHECK (available_balance >= 0)');
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT check_reserved_balance_non_negative CHECK (reserved_balance >= 0)');
        }

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->string('type'); // demo_bonus, credit, reserve, release, debit, refund, adjustment
            $table->decimal('amount', 20, 6);
            $table->char('currency', 3)->default('EGP');
            $table->string('reference_type')->nullable();
            $table->string('reference_id')->nullable();
            $table->decimal('balance_available_after', 20, 6);
            $table->decimal('balance_reserved_after', 20, 6);
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['wallet_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
