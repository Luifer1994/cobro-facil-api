<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un cobro pagado con varios medios (parte en efectivo y parte en Nequi) son varios pagos, uno por medio, con el mismo
 * group_id: cada parte cuenta en su medio (la caja y lo de otros medios) y el recibo los muestra juntos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->uuid('group_id')->nullable()->after('loan_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('group_id'));
    }
};
