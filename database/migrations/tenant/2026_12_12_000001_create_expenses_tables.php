<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gastos del cobrador en la calle (gasolina, almuerzo, recargas…), por categoría y de la ruta.
 * La categoría pone el tope diario por ruta y si pide foto. El id lo puede mandar el celular (sin señal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 60);
            $table->unsignedBigInteger('daily_cap')->nullable();
            $table->boolean('requires_photo')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('collection_route_id')->constrained('collection_routes')->restrictOnDelete();
            $table->foreignUuid('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('note', 255)->nullable();
            $table->string('evidence_url', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->foreignUuid('spent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->string('status', 20)->default('valid');
            $table->foreignUuid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['collection_route_id', 'recorded_at']);
            $table->index(['expense_category_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
