<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A previous local execution created this table before recording the
        // migration. Preserve any existing certification data and allow the
        // remaining dependent tables to be installed.
        if (Schema::hasTable('certificaciones')) {
            return;
        }

        Schema::create('certificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_productora_id')->constrained('organizaciones_productoras')->cascadeOnDelete();
            $table->foreignId('predio_id')->nullable()->constrained()->nullOnDelete();
            $table->string('codigo', 50);
            $table->string('nombre');
            $table->enum('estado', ['en_preparacion', 'listo_para_auditoria', 'en_auditoria', 'con_observaciones', 'certificado', 'vencido'])->default('en_preparacion');
            $table->string('entidad_certificadora')->nullable();
            $table->string('numero_certificado')->nullable();
            $table->date('fecha_emision')->nullable();
            $table->date('fecha_vencimiento')->nullable();
            $table->boolean('exigida_por_comprador')->default(false);
            $table->json('alcance')->nullable();
            $table->timestamps();

            $table->index(['organizacion_productora_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificaciones');
    }
};
