<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Índices de lo que se consulta todo el tiempo: la cuenta de la caja abierta sale en cada sincronización de cada celular.
 * Postgres no crea índice para una llave foránea. Solo agrega: no cambia ningún dato.
 */
return new class extends Migration
{
    private const INDEXES = [
        'payments_collected_by_recorded_at_index' => 'payments (collected_by, recorded_at)',
        'payments_client_id_index' => 'payments (client_id)',
        'loans_created_by_created_at_index' => 'loans (created_by, created_at)',
        'loans_renewed_from_id_index' => 'loans (renewed_from_id)',
        'expenses_spent_by_recorded_at_index' => 'expenses (spent_by, recorded_at)',
        'expense_payments_expense_id_index' => 'expense_payments (expense_id)',
        'payment_allocations_payment_id_index' => 'payment_allocations (payment_id)',
        'payment_allocations_loan_installment_id_index' => 'payment_allocations (loan_installment_id)',
        'loan_disbursements_loan_id_index' => 'loan_disbursements (loan_id)',
        'loan_charges_loan_id_index' => 'loan_charges (loan_id)',
        'cash_session_top_ups_cash_session_id_index' => 'cash_session_top_ups (cash_session_id)',
        'collection_visits_client_id_recorded_at_index' => 'collection_visits (client_id, recorded_at)',
        'positions_recorded_at_index' => 'positions (recorded_at)',
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $target) {
            DB::statement("CREATE INDEX IF NOT EXISTS {$name} ON {$target}");
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::INDEXES) as $name) {
            DB::statement("DROP INDEX IF EXISTS {$name}");
        }
    }
};
