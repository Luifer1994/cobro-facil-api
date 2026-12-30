<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cuánto vale una unidad de la moneda del precio (COP) en cada moneda (base central). Una fila por moneda, con el último cambio bueno. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('base', 3);
            $table->string('currency', 3);
            $table->decimal('rate', 24, 12);
            $table->date('date');
            $table->timestamps();

            $table->unique(['base', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
