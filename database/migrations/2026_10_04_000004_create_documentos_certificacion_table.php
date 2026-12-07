<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('documentos_certificacion')) {
            return;
        }

        Schema::create('documentos_certificacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paso_certificacion_id')->constrained('pasos_certificacion')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('titulo')->nullable();
            $table->string('tipo_documento_codigo', 80)->nullable();
            $table->string('nombre_original');
            $table->string('ruta_archivo');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('tamano_bytes');
            $table->date('fecha_documento')->nullable();
            $table->date('fecha_vencimiento')->nullable();
            $table->timestamps();

            $table->index(['paso_certificacion_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_certificacion');
    }
};
