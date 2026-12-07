<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_soporte', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo')->unique();
            $table->foreignId('solicitante_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asesor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tema');
            $table->string('asunto', 150);
            $table->string('estado')->default('abierto');
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('requisito_roadmap_id')->nullable()->constrained('requisitos_roadmap')->nullOnDelete();
            $table->foreignId('certificacion_id')->nullable()->constrained('certificaciones')->nullOnDelete();
            $table->json('contexto_snapshot')->nullable();
            $table->timestamp('ultima_actividad_en');
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamp('cerrado_en')->nullable();
            $table->string('motivo_cierre')->nullable();
            $table->uuid('identificador_envio');
            $table->timestamps();
            $table->unique(['solicitante_id', 'identificador_envio'], 'solicitudes_envio_unico');
            $table->index(['asesor_id', 'estado', 'ultima_actividad_en'], 'solicitudes_asesor_estado');
            $table->index(['solicitante_id', 'ultima_actividad_en'], 'solicitudes_propietario');
        });
        Schema::create('mensajes_soporte', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_soporte_id')->constrained('solicitudes_soporte')->cascadeOnDelete();
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cuerpo');
            $table->uuid('identificador_envio');
            $table->timestamps();
            $table->unique(['solicitud_soporte_id', 'autor_id', 'identificador_envio'], 'mensajes_envio_unico');
        });
        Schema::create('documentos_compartidos_soporte', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_soporte_id')->constrained('solicitudes_soporte')->cascadeOnDelete();
            $table->foreignId('documento_requisito_id')->nullable()->constrained(table: 'documentos_requisito', indexName: 'compartidos_requisito_fk')->nullOnDelete();
            $table->foreignId('documento_certificacion_id')->nullable()->constrained(table: 'documentos_certificacion', indexName: 'compartidos_certificacion_fk')->nullOnDelete();
            $table->string('tipo_documento');
            $table->unsignedBigInteger('documento_id_original');
            $table->string('nombre_snapshot');
            $table->foreignId('compartido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('compartido_en');
            $table->timestamp('revocado_en')->nullable();
            $table->string('motivo_revocacion')->nullable();
            $table->timestamps();
        });
        Schema::create('eventos_soporte', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_soporte_id')->constrained('solicitudes_soporte')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo');
            $table->json('datos')->nullable();
            $table->timestamps();
        });
        Schema::create('lecturas_soporte', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_soporte_id')->constrained('solicitudes_soporte')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('ultimo_mensaje_id')->default(0);
            $table->timestamps();
            $table->unique(['solicitud_soporte_id', 'user_id']);
        });
        Schema::create('registros_auditoria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion');
            $table->string('recurso_tipo')->nullable();
            $table->unsignedBigInteger('recurso_id')->nullable();
            $table->json('datos')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'registros_auditoria', 'lecturas_soporte', 'eventos_soporte', 'documentos_compartidos_soporte', 'mensajes_soporte', 'solicitudes_soporte'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
