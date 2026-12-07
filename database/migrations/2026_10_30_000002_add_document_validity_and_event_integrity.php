<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['documentos_requisito', 'documentos_certificacion'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->boolean('sin_vencimiento')->default(false));
        }
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE eventos_avance ADD CONSTRAINT eventos_un_destino CHECK ((requisito_roadmap_id IS NULL) <> (paso_certificacion_id IS NULL))');
        } elseif (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $evento) {
                DB::statement('CREATE TRIGGER eventos_destino_'.strtolower($evento).' BEFORE '.$evento.' ON eventos_avance WHEN (NEW.requisito_roadmap_id IS NULL) = (NEW.paso_certificacion_id IS NULL) BEGIN SELECT RAISE(ABORT, \'El evento debe tener exactamente un destino\'); END');
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE eventos_avance DROP CHECK eventos_un_destino');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS eventos_destino_insert');
            DB::statement('DROP TRIGGER IF EXISTS eventos_destino_update');
        }
        foreach (['documentos_requisito', 'documentos_certificacion'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn('sin_vencimiento'));
        }
    }
};
