<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('requisitos_roadmap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('predio_id')->constrained('predios')->cascadeOnDelete();
            $table->string('codigo_tramite');
            $table->string('nombre');
            $table->enum('categoria', ['legal', 'destino', 'comercial']);
            $table->enum('estado', ['completado', 'en_revision', 'en_proceso', 'bloqueado']);
            $table->string('dependencia_codigo')->nullable();
            $table->date('fecha_limite')->nullable();
            $table->decimal('costo_calculado', 8, 2)->default(0.00);
            $table->string('documento_adjunto')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requisitos_roadmap');
    }
};
