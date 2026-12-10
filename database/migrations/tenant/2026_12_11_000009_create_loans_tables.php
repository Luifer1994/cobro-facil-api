<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->bigInteger('number')->generatedAs()->unique();
            $table->foreignUuid('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignUuid('collection_route_id')->constrained('collection_routes')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->string('type', 20)->default('fixed');
            $table->unsignedBigInteger('amount');
            $table->decimal('interest_rate', 5, 2);
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('installment_amount');
            $table->unsignedSmallInteger('installments_count');
            $table->string('frequency', 20);
            $table->unsignedSmallInteger('every_days')->nullable();
            $table->json('off_days');
            $table->boolean('skip_holidays')->default(true);
            $table->unsignedInteger('rounding')->default(100);
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignUuid('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->uuid('renewed_from_id')->nullable();
            $table->unsignedBigInteger('renewal_balance')->default(0);
            $table->unsignedBigInteger('delivered_amount');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['collection_route_id', 'status']);
            $table->index(['client_id', 'status']);
        });

        // En Postgres la llave a la misma tabla necesita la primaria ya creada.
        Schema::table('loans', function (Blueprint $table) {
            $table->foreign('renewed_from_id')->references('id')->on('loans')->nullOnDelete();
        });

        Schema::create('loan_installments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->date('due_date');
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('paid')->default(0);
            $table->timestamps();

            $table->unique(['loan_id', 'number']);
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_installments');
        Schema::dropIfExists('loans');
    }
};
