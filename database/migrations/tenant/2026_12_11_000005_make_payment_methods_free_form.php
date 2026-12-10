<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los medios de pago los arma cada negocio (nombre, logo, cuenta y QR opcionales): sin tipos fijos.
 * Lo que crea el sistema (el efectivo) queda marcado con is_system y no se puede tocar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->boolean('is_system')->default(false)->after('name');
            $table->string('logo_path')->nullable()->after('account_holder');
            $table->timestamp('logo_uploaded_at')->nullable()->after('logo_path');
        });

        DB::table('payment_methods')->where('type', 'cash')->update(['is_system' => true]);

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn(['type', 'breb_key']);
        });
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('type', 20)->default('other');
            $table->string('breb_key', 60)->nullable();
        });

        DB::table('payment_methods')->where('is_system', true)->update(['type' => 'cash']);

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn(['is_system', 'logo_path', 'logo_uploaded_at']);
        });
    }
};
