<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versiones_requisito', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalogo_requisito_id')->constrained('catalogo_requisitos')->cascadeOnDelete();
            $table->foreignId('fuente_regulatoria_id')->nullable()->constrained('fuentes_regulatorias')->nullOnDelete();
            $table->string('version');
            $table->enum('tipo_regla', ['oficial_base', 'oficial_condicional', 'comercial_condicional', 'informativo']);
            $table->enum('estado_catalogo', ['borrador', 'activo', 'pendiente_confirmacion', 'deshabilitado'])->default('borrador');
            $table->json('condiciones')->nullable();
            $table->json('dependencias')->nullable();
            $table->json('evidencias_esperadas')->nullable();
            $table->text('explicacion');
            $table->string('estado_inicial')->default('en_proceso');
            $table->unsignedSmallInteger('plazo_referencial_dias')->nullable();
            $table->json('configuracion_costo')->nullable();
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->timestamps();

            $table->unique(['catalogo_requisito_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versiones_requisito');
    }
};
