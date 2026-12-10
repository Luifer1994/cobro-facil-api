<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El logo y el QR viven en el bucket (Cloudflare R2): se guarda su URL pública, no una ruta del disco. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->renameColumn('logo_path', 'logo_url');
            $table->renameColumn('qr_path', 'qr_url');
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('logo_url', 500)->nullable()->change();
            $table->string('qr_url', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->renameColumn('logo_url', 'logo_path');
            $table->renameColumn('qr_url', 'qr_path');
        });
    }
};
