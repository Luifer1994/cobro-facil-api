<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Con qué se pagó cada gasto: uno o varios medios (efectivo, Nequi…). Solo lo pagado en efectivo sale de la caja del
 * cobrador. Los gastos que ya existían quedan pagados en efectivo, como se contaban hasta ahora.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        $cash = DB::table('payment_methods')->where('is_system', true)->value('id');
        if (! $cash) {
            return;
        }
        DB::table('expenses')->orderBy('recorded_at')->get(['id', 'amount', 'created_at'])
            ->each(fn ($expense) => DB::table('expense_payments')->insert([
                'id' => (string) Str::uuid7(),
                'expense_id' => $expense->id,
                'payment_method_id' => $cash,
                'amount' => $expense->amount,
                'created_at' => $expense->created_at,
                'updated_at' => $expense->created_at,
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_payments');
    }
};
