<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('document_type', 5)->nullable()->after('slug');
            $table->string('document_number', 20)->nullable()->unique()->after('document_type');
            $table->string('email')->nullable()->after('document_number');
            $table->string('phone', 10)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropUnique(['document_number']);
            $table->dropColumn(['document_type', 'document_number', 'email', 'phone']);
        });
    }
};
