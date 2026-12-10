<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ruta de cobro: un grupo de clientes con su color en el mapa, su meta del día y quién la cobra. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_routes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 80)->unique();
            $table->string('color', 20)->default('emerald');
            $table->unsignedBigInteger('daily_goal')->default(0);
            $table->unsignedBigInteger('loan_limit')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('collection_route_user', function (Blueprint $table) {
            $table->foreignUuid('collection_route_id')->constrained('collection_routes')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();

            $table->primary(['collection_route_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_route_user');
        Schema::dropIfExists('collection_routes');
    }
};
