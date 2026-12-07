<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE solicitudes_soporte ADD COLUMN predio_id INTEGER REFERENCES predios(id) ON DELETE SET NULL');
        } else {
            Schema::table('solicitudes_soporte', function (Blueprint $table): void {
                $table->foreignId('predio_id')->nullable()->constrained()->nullOnDelete();
            });
        }
        Schema::create('adjuntos_soporte', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('solicitud_soporte_id')->constrained('solicitudes_soporte')->cascadeOnDelete();
            $table->string('operacion', 80);
            $table->string('nombre_original');
            $table->string('ruta_archivo');
            $table->string('mime_type');
            $table->unsignedBigInteger('tamano_bytes');
            $table->timestamps();
            $table->unique(['solicitud_soporte_id', 'operacion']);
        });
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE documentos_compartidos_soporte ADD COLUMN adjunto_soporte_id INTEGER REFERENCES adjuntos_soporte(id) ON DELETE SET NULL');
        } else {
            Schema::table('documentos_compartidos_soporte', function (Blueprint $table): void {
                $table->foreignId('adjunto_soporte_id')->nullable()->constrained('adjuntos_soporte')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('documentos_compartidos_soporte', fn (Blueprint $table) => DB::getDriverName() === 'sqlite' ? $table->dropColumn('adjunto_soporte_id') : $table->dropConstrainedForeignId('adjunto_soporte_id'));
        Schema::dropIfExists('adjuntos_soporte');
        Schema::table('solicitudes_soporte', fn (Blueprint $table) => DB::getDriverName() === 'sqlite' ? $table->dropColumn('predio_id') : $table->dropConstrainedForeignId('predio_id'));
    }
};
