<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cliente del negocio (no de una ruta): cédula única, cómo ubicarlo (dirección y pin del mapa) y sus fotos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('document_number', 20)->unique();
            $table->string('name', 120)->index();
            $table->string('phone', 10)->nullable()->index();
            $table->string('occupation', 80)->nullable();
            $table->string('address', 160)->nullable();
            $table->string('neighborhood', 80)->nullable();
            $table->string('reference_name', 120)->nullable();
            $table->string('reference_phone', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('location_accuracy')->nullable();
            $table->string('photo_url', 500)->nullable();
            $table->string('document_photo_url', 500)->nullable();
            $table->string('house_photo_url', 500)->nullable();
            $table->string('business_photo_url', 500)->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
