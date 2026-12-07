<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_productivas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('departamento');
            $table->string('provincia');
            $table->string('distrito');
            $table->timestamps();
        });
        Schema::create('cultivos_campanas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unidad_productiva_id')->constrained('unidades_productivas')->cascadeOnDelete();
            $table->string('cultivo', 100);
            $table->string('variedad', 100);
            $table->string('campana', 20)->nullable();
            $table->timestamps();
        });
        // SQLite admite REFERENCES al añadir una columna nullable. Evitar el
        // rebuild de Laravel: borrar la tabla padre activaría los CASCADE.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE predios ADD COLUMN cultivo_campana_id INTEGER REFERENCES cultivos_campanas(id) ON DELETE SET NULL');
            DB::statement('ALTER TABLE predios ADD COLUMN perfil_anterior_id INTEGER REFERENCES predios(id) ON DELETE SET NULL');
        }
        Schema::table('predios', function (Blueprint $table): void {
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreignId('cultivo_campana_id')->nullable()->constrained('cultivos_campanas')->nullOnDelete();
                $table->foreignId('perfil_anterior_id')->nullable()->constrained('predios')->nullOnDelete();
            }
            $table->timestamp('archivado_en')->nullable();
            $table->uuid('operacion')->nullable();
            $table->unique(['user_id', 'operacion']);
        });
        Schema::table('certificaciones', function (Blueprint $table): void {
            $table->timestamp('archivado_en')->nullable();
        });
        // No fusionar terrenos antiguos por su nombre: no es una identidad fiable.
        DB::table('predios')->orderBy('id')->chunkById(200, function ($filas): void {
            foreach ($filas as $fila) {
                $unidad = DB::table('unidades_productivas')->insertGetId([
                    'user_id' => $fila->user_id, 'nombre' => $fila->nombre_unidad,
                    'departamento' => $fila->departamento, 'provincia' => $fila->provincia,
                    'distrito' => $fila->distrito, 'created_at' => $fila->created_at, 'updated_at' => $fila->updated_at,
                ]);
                $cultivo = DB::table('cultivos_campanas')->insertGetId([
                    'unidad_productiva_id' => $unidad, 'cultivo' => $fila->cultivo,
                    'variedad' => $fila->variedad, 'campana' => $fila->campana,
                    'created_at' => $fila->created_at, 'updated_at' => $fila->updated_at,
                ]);
                DB::table('predios')->where('id', $fila->id)->update(['cultivo_campana_id' => $cultivo]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificaciones', fn (Blueprint $table) => $table->dropColumn('archivado_en'));
        Schema::table('predios', function (Blueprint $table): void {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['cultivo_campana_id']);
                $table->dropForeign(['perfil_anterior_id']);
            }
            $table->dropUnique(['user_id', 'operacion']);
            $table->dropColumn(['cultivo_campana_id', 'perfil_anterior_id', 'archivado_en', 'operacion']);
        });
        Schema::dropIfExists('cultivos_campanas');
        Schema::dropIfExists('unidades_productivas');
    }
};
