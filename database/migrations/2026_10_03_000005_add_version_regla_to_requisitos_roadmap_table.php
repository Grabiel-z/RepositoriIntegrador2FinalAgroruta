<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitos_roadmap', function (Blueprint $table) {
            $table->foreignId('version_requisito_id')->nullable()->after('predio_id')
                ->constrained('versiones_requisito')->nullOnDelete();
            $table->json('origen_regla')->nullable()->after('documento_adjunto');
        });
    }

    public function down(): void
    {
        Schema::table('requisitos_roadmap', function (Blueprint $table) {
            $table->dropConstrainedForeignId('version_requisito_id');
            $table->dropColumn('origen_regla');
        });
    }
};
