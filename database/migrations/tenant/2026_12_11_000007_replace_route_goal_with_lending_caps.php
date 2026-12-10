<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una ruta ya no tiene meta diaria: tiene dos topes opcionales (null = sin tope).
 * max_loan_amount: ningún crédito de la ruta puede pasar de este valor.
 * max_portfolio: dinero en la calle (saldo pendiente de la ruta); al llegar aquí no se presta más.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_routes', function (Blueprint $table) {
            $table->dropColumn('daily_goal');
            $table->renameColumn('loan_limit', 'max_portfolio');
        });

        Schema::table('collection_routes', function (Blueprint $table) {
            $table->unsignedBigInteger('max_loan_amount')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('collection_routes', function (Blueprint $table) {
            $table->dropColumn('max_loan_amount');
            $table->renameColumn('max_portfolio', 'loan_limit');
        });

        Schema::table('collection_routes', function (Blueprint $table) {
            $table->unsignedBigInteger('daily_goal')->default(0);
        });
    }
};
