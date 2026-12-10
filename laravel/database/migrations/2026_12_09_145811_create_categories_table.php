<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20); // income | expense
            $table->string('icon', 50)->nullable();
            $table->string('color', 20)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_type_check CHECK (type IN ('income', 'expense'))");

        // Prevent duplicate custom category names per user (ignoring soft-deleted rows)
        DB::statement("
            CREATE UNIQUE INDEX categories_user_name_type_unique
            ON categories (user_id, LOWER(name), type)
            WHERE user_id IS NOT NULL AND deleted_at IS NULL
        ");

        // Prevent duplicate predefined category names (ignoring soft-deleted rows)
        DB::statement("
            CREATE UNIQUE INDEX categories_predefined_name_type_unique
            ON categories (LOWER(name), type)
            WHERE user_id IS NULL AND deleted_at IS NULL
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
