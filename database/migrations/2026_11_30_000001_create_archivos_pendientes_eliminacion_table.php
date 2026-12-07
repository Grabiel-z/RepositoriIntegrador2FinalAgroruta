<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_pendientes_eliminacion', function (Blueprint $table) {
            $table->id();
            $table->string('disco', 40)->default('local');
            $table->string('tipo', 20);
            $table->string('ruta', 500);
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->string('ultimo_error', 500)->nullable();
            $table->timestamp('siguiente_intento_en')->nullable();
            $table->timestamps();

            $table->index(['siguiente_intento_en', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_pendientes_eliminacion');
    }
};
