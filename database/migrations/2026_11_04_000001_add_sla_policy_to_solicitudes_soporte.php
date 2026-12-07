<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_soporte', function (Blueprint $table): void {
            $table->string('sla_politica', 80)->nullable();
            $table->unsignedInteger('sla_respuesta_minutos')->nullable();
            $table->unsignedInteger('sla_resolucion_minutos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_soporte', function (Blueprint $table): void {
            $table->dropColumn(['sla_politica', 'sla_respuesta_minutos', 'sla_resolucion_minutos']);
        });
    }
};
