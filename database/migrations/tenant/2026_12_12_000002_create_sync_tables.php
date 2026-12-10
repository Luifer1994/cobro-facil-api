<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sin conexión: cada tabla que baja al celular lleva `sync_version`, tomado de una secuencia global (`sync_version_seq`)
 * en cada insert o update (trait Syncable). El pull pide "lo que tenga versión mayor que N".
 * sync_deletions: lo borrado · sync_commands: lo que subió el celular (idempotencia) · positions: el rastro GPS.
 */
return new class extends Migration
{
    /** Tablas de una ruta: índice (ruta, versión), que es como las pide el pull. */
    private const ROUTE_TABLES = ['loans', 'payments', 'collection_visits', 'expenses'];

    private const BUSINESS_TABLES = ['clients', 'payment_methods', 'business_settings', 'collection_routes', 'expense_categories'];

    public function up(): void
    {
        DB::statement('CREATE SEQUENCE IF NOT EXISTS sync_version_seq');

        foreach ([...self::ROUTE_TABLES, ...self::BUSINESS_TABLES] as $table) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN sync_version bigint");
            // Las filas de hoy reciben versión en el orden en que cambiaron.
            DB::statement("UPDATE {$table} SET sync_version = numbered.version FROM (
                SELECT id, nextval('sync_version_seq') AS version FROM (SELECT id FROM {$table} ORDER BY updated_at NULLS FIRST, id) ordered
            ) numbered WHERE {$table}.id = numbered.id");
            // El default cubre un insert que no pase por el modelo.
            DB::statement("ALTER TABLE {$table} ALTER COLUMN sync_version SET DEFAULT nextval('sync_version_seq'), ALTER COLUMN sync_version SET NOT NULL");

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                in_array($table, self::ROUTE_TABLES, true)
                    ? $blueprint->index(['collection_route_id', 'sync_version'])
                    : $blueprint->index('sync_version');
            });
        }

        Schema::create('sync_deletions', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 60);
            $table->uuid('record_id');
            $table->uuid('collection_route_id')->nullable();
            $table->bigInteger('sync_version')->index();
            $table->timestamp('created_at')->nullable();
        });
        DB::statement("ALTER TABLE sync_deletions ALTER COLUMN sync_version SET DEFAULT nextval('sync_version_seq')");

        Schema::create('sync_commands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->uuid('entity_id')->nullable();
            $table->string('status', 20);
            $table->unsignedSmallInteger('code')->nullable();
            $table->jsonb('response')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['user_id', 'received_at']);
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('collection_route_id')->nullable()->constrained('collection_routes')->nullOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->float('accuracy')->nullable();
            $table->float('speed')->nullable();
            $table->float('heading')->nullable();
            $table->float('battery')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
        Schema::dropIfExists('sync_commands');
        Schema::dropIfExists('sync_deletions');

        foreach ([...self::ROUTE_TABLES, ...self::BUSINESS_TABLES] as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn('sync_version'));
        }

        DB::statement('DROP SEQUENCE IF EXISTS sync_version_seq');
    }
};
