<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve the table if a previous local migration run created it
        // before its foreign-key statement could be recorded.
        if (Schema::hasTable('pasos_certificacion')) {
            return;
        }

        Schema::create('pasos_certificacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificacion_id')->constrained('certificaciones')->cascadeOnDelete();
            $table->string('codigo', 80);
            $table->string('nombre');
            $table->text('descripcion');
            $table->unsignedSmallInteger('orden');
            $table->enum('estado', ['por_organizar', 'organizado'])->default('por_organizar');
            $table->json('documentos_esperados')->nullable();
            $table->json('fuentes')->nullable();
            $table->timestamps();

            $table->unique(['certificacion_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pasos_certificacion');
    }
};
