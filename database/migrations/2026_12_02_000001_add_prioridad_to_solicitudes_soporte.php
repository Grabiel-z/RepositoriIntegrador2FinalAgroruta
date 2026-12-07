<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_soporte', function (Blueprint $table): void {
            $table->string('prioridad', 20)->default('media')->after('tema')->index();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_soporte', function (Blueprint $table): void {
            $table->dropIndex(['prioridad']);
            $table->dropColumn('prioridad');
        });
    }
};
