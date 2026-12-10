<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cobros: cada pago se reparte en las cuotas (payment_allocations) para poder anularlo y devolver todo igual.
 * El id lo puede mandar el celular (sin señal, para no guardar dos veces el mismo pago).
 * collection_visits guarda los "no pagó" con su motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->bigInteger('number')->generatedAs()->unique();
            $table->foreignUuid('loan_id')->constrained('loans')->restrictOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignUuid('collection_route_id')->constrained('collection_routes')->restrictOnDelete();
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('valid');
            $table->string('evidence_url', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('location_accuracy')->nullable();
            $table->unsignedInteger('distance_meters')->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignUuid('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->foreignUuid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['collection_route_id', 'recorded_at']);
            $table->index(['loan_id', 'status']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignUuid('loan_installment_id')->constrained('loan_installments')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
        });

        Schema::create('collection_visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignUuid('collection_route_id')->constrained('collection_routes')->restrictOnDelete();
            $table->string('reason', 30);
            $table->string('note', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('distance_meters')->nullable();
            $table->foreignUuid('visited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['collection_route_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_visits');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
    }
};
