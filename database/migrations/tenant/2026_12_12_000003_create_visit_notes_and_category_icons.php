<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * visit_notes: notas rápidas del "no pagó" ("No estaba", "No tenía para la cuota"…), del negocio. El cobrador toca una
 * en vez de escribir, y puede crear otra ahí mismo (también sin señal: el id lo pone el celular). `uses` las ordena.
 * expense_categories.icon: el ícono de la categoría en la app (gasolina, comida, recarga…).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('text', 80);
            $table->unsignedInteger('uses')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE visit_notes ADD COLUMN sync_version bigint NOT NULL DEFAULT nextval('sync_version_seq')");
        Schema::table('visit_notes', fn (Blueprint $table) => $table->index('sync_version'));
        DB::statement('CREATE UNIQUE INDEX visit_notes_text_unique ON visit_notes (lower(text))');

        Schema::table('expense_categories', fn (Blueprint $table) => $table->string('icon', 30)->default('other')->after('name'));
    }

    public function down(): void
    {
        Schema::table('expense_categories', fn (Blueprint $table) => $table->dropColumn('icon'));
        Schema::dropIfExists('visit_notes');
    }
};
