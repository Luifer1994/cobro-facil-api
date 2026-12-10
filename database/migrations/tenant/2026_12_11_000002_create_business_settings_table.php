<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reglas del negocio (una sola fila). Las usan el cálculo de cuotas del celular y el del backend:
 * las frecuencias y los días sin cobro llevan las mismas claves que src/lib/loan de la app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->json('interest_options');
            $table->decimal('default_interest', 5, 2)->default(20);
            $table->boolean('collectors_can_change_interest')->default(true);
            $table->boolean('show_monthly_rate')->default(true);
            $table->json('off_days');
            $table->boolean('skip_holidays')->default(true);
            $table->json('frequencies');
            $table->unsignedInteger('rounding')->default(100);
            $table->string('overpayment_mode', 10)->default('next');
            $table->unsignedSmallInteger('overdue_after')->default(3);
            $table->unsignedBigInteger('late_fee')->nullable();
            $table->boolean('geofence_alert')->default(true);
            $table->unsignedInteger('geofence_meters')->default(300);
            $table->boolean('live_tracking')->default(true);
            $table->time('route_starts_at')->default('06:00');
            $table->time('route_ends_at')->default('19:00');
            $table->boolean('void_requires_approval')->default(true);
            $table->boolean('offline_mode')->default(true);
            $table->boolean('whatsapp_reminders')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
