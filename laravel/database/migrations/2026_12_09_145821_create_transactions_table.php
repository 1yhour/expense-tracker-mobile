<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // income | expense
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->string('description', 255)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('income', 'expense'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_amount_positive_check CHECK (amount > 0)");

        // Composite partial indexes for history, filters, dashboard summaries, and budgets
        DB::statement("
            CREATE INDEX transactions_user_date_idx
            ON transactions (user_id, transaction_date DESC)
            WHERE deleted_at IS NULL
        ");

        DB::statement("
            CREATE INDEX transactions_user_type_date_idx
            ON transactions (user_id, type, transaction_date)
            WHERE deleted_at IS NULL
        ");

        DB::statement("
            CREATE INDEX transactions_user_category_date_idx
            ON transactions (user_id, category_id, transaction_date)
            WHERE deleted_at IS NULL
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
