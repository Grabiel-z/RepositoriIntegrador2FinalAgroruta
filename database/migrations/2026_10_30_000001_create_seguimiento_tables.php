<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitos_roadmap', function (Blueprint $table) {
            $table->json('dependencias')->nullable();
        });
        Schema::table('pasos_certificacion', function (Blueprint $table) {
            $table->string('estado', 40)->default('por_organizar')->change();
            $table->json('exclusiones')->nullable();
            $table->json('dependencias')->nullable();
        });
        Schema::create('miembros_organizacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_productora_id')->constrained('organizaciones_productoras')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('funcion', 20)->default('miembro');
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('aceptado_en')->nullable();
            $table->timestamp('revocado_en')->nullable();
            $table->timestamps();
            $table->unique(['organizacion_productora_id', 'user_id'], 'miembros_org_usuario_unique');
        });
        Schema::create('predios_organizacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_productora_id')->constrained('organizaciones_productoras')->cascadeOnDelete();
            $table->foreignId('predio_id')->constrained()->cascadeOnDelete();
            $table->boolean('documentos')->default(false);
            $table->timestamp('revocado_en')->nullable();
            $table->timestamps();
            $table->unique(['organizacion_productora_id', 'predio_id'], 'predios_org_unique');
        });
        Schema::create('eventos_avance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisito_roadmap_id')->nullable()->constrained('requisitos_roadmap')->cascadeOnDelete();
            $table->foreignId('paso_certificacion_id')->nullable()->constrained('pasos_certificacion')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('anterior', 40)->nullable();
            $table->string('estado', 40);
            $table->boolean('historico_desconocido')->default(false);
            $table->timestamp('ocurrido_en');
            $table->index(['requisito_roadmap_id', 'ocurrido_en']);
            $table->index(['paso_certificacion_id', 'ocurrido_en']);
        });
        Schema::create('reportes_consolidados', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('filtros');
            $table->json('captura');
            $table->string('estado', 20)->default('pendiente');
            $table->string('error')->nullable();
            $table->timestamp('vence_en');
            $table->timestamps();
        });
        Schema::create('lotes_carga', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certificacion_id')->constrained('certificaciones')->cascadeOnDelete();
            $table->uuid('operacion');
            $table->timestamps();
            $table->unique(['user_id', 'operacion']);
        });
        Schema::create('items_carga', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lote_id')->constrained('lotes_carga')->cascadeOnDelete();
            $table->uuid('operacion');
            $table->foreignId('paso_certificacion_id')->constrained('pasos_certificacion')->cascadeOnDelete();
            $table->foreignId('documento_certificacion_id')->nullable()->constrained('documentos_certificacion')->nullOnDelete();
            $table->json('metadatos');
            $table->string('estado', 20)->default('pendiente');
            $table->string('error')->nullable();
            $table->timestamps();
            $table->unique(['lote_id', 'operacion']);
        });
        Schema::create('alertas_documentales', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 180)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('notificacion_id');
            $table->timestamps();
        });
        DB::table('organizaciones_productoras')->orderBy('id')->each(function (object $org): void {
            DB::table('miembros_organizacion')->insert(['organizacion_productora_id' => $org->id, 'user_id' => $org->user_id, 'funcion' => 'responsable', 'estado' => 'activo', 'aceptado_en' => now(), 'created_at' => now(), 'updated_at' => now()]);
        });
        foreach (['requisitos_roadmap' => 'requisito_roadmap_id', 'pasos_certificacion' => 'paso_certificacion_id'] as $tabla => $columna) {
            DB::table($tabla)->orderBy('id')->each(function (object $fila) use ($tabla, $columna): void {
                if ($tabla === 'requisitos_roadmap') {
                    $origen = json_decode($fila->origen_regla ?? '{}', true);
                    $version = $fila->version_requisito_id ? DB::table('versiones_requisito')->find($fila->version_requisito_id) : null;
                    $dependencias = $origen['dependencias'] ?? ($version ? json_decode($version->dependencias ?? '[]', true) : ($fila->dependencia_codigo ? [$fila->dependencia_codigo] : []));
                    DB::table($tabla)->where('id', $fila->id)->update(['dependencias' => json_encode($dependencias)]);
                }
                DB::table('eventos_avance')->insert([$columna => $fila->id, 'estado' => $fila->estado, 'historico_desconocido' => true, 'ocurrido_en' => now()]);
            });
        }
    }

    public function down(): void
    {
        foreach (['alertas_documentales', 'items_carga', 'lotes_carga', 'reportes_consolidados', 'eventos_avance', 'predios_organizacion', 'miembros_organizacion'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
        Schema::table('requisitos_roadmap', fn (Blueprint $table) => $table->dropColumn('dependencias'));
        Schema::table('pasos_certificacion', fn (Blueprint $table) => $table->dropColumn(['exclusiones', 'dependencias']));
    }
};
