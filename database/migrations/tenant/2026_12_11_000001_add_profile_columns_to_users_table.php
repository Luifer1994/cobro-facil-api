<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usuario de un negocio: entra con celular o correo (el correo es opcional) y, si cobra,
 * lleva su base diaria, su tope para prestar sin aprobación y sus reglas al cobrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 10)->nullable()->unique()->after('email');
            $table->string('document_number', 20)->nullable()->after('phone');
            $table->unsignedBigInteger('daily_base')->nullable()->after('is_active');
            $table->unsignedBigInteger('loan_limit')->nullable()->after('daily_base');
            $table->boolean('can_change_interest')->default(false)->after('loan_limit');
            $table->boolean('require_payment_photo')->default(false)->after('can_change_interest');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'document_number', 'daily_base', 'loan_limit', 'can_change_interest', 'require_payment_photo']);
        });
    }
};
