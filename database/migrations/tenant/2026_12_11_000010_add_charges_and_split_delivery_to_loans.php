<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Cargos al prestar (seguro, papelería…) que se descuentan de lo que se entrega,
 * y entrega repartida en varios medios (efectivo + Nequi…). Reemplaza loans.payment_method_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            $table->json('loan_charges')->default('[]');
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->unsignedBigInteger('charges_total')->default(0);
        });

        Schema::create('loan_charges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('type', 10);
            $table->decimal('value', 12, 2);
            $table->unsignedBigInteger('amount');
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('loan_disbursements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        DB::table('loans')->whereNotNull('payment_method_id')->where('delivered_amount', '>', 0)->orderBy('number')
            ->get(['id', 'payment_method_id', 'delivered_amount', 'created_at'])
            ->each(fn ($loan) => DB::table('loan_disbursements')->insert([
                'id' => (string) Str::uuid7(),
                'loan_id' => $loan->id,
                'payment_method_id' => $loan->payment_method_id,
                'amount' => $loan->delivered_amount,
                'created_at' => $loan->created_at,
                'updated_at' => $loan->created_at,
            ]));

        Schema::table('loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->foreignUuid('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->dropColumn('charges_total');
        });
        Schema::dropIfExists('loan_disbursements');
        Schema::dropIfExists('loan_charges');
        Schema::table('business_settings', function (Blueprint $table) {
            $table->dropColumn('loan_charges');
        });
    }
};
