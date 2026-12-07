<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuentes_regulatorias', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('autoridad');
            $table->string('titulo');
            $table->string('url', 2048)->nullable();
            $table->string('estado_revision')->default('por_revisar');
            $table->date('verificada_en')->nullable();
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->json('alcance')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuentes_regulatorias');
    }
};
