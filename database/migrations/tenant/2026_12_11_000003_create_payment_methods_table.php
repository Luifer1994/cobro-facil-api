<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cómo puede pagar el cliente. El efectivo siempre existe; los demás llevan la cuenta y la imagen
 * del QR que el negocio descarga de su banco y el cobrador muestra al cobrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 20);
            $table->string('name', 60);
            $table->string('account_number', 40)->nullable();
            $table->string('account_holder', 120)->nullable();
            $table->string('breb_key', 60)->nullable();
            $table->string('qr_path')->nullable();
            $table->timestamp('qr_uploaded_at')->nullable();
            $table->boolean('require_proof')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
