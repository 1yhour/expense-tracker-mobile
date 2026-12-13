<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('period_month'); // Always 1st day of month (e.g., 2026-12-01)
            $table->decimal('amount_limit', 15, 2);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_amount_limit_positive_check CHECK (amount_limit > 0)");
        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_period_month_first_day_check CHECK (EXTRACT(DAY FROM period_month) = 1)");

        // PostgreSQL 15+ NULLS NOT DISTINCT: prevents multiple overall (NULL category_id) budgets in the same month
        DB::statement("
            ALTER TABLE budgets
            ADD CONSTRAINT budgets_user_month_category_unique
            UNIQUE NULLS NOT DISTINCT (user_id, period_month, category_id)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
