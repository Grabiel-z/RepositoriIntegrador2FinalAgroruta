<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_soporte', function (Blueprint $table): void {
            $table->timestamp('primera_respuesta_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_soporte', function (Blueprint $table): void {
            $table->dropColumn('primera_respuesta_en');
        });
    }
};
