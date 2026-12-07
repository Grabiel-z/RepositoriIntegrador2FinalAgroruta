<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizaciones_productoras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->enum('tipo', ['individual', 'asociacion', 'cooperativa']);
            $table->string('ruc', 11)->nullable();
            $table->string('representante_legal')->nullable();
            $table->unsignedInteger('cantidad_miembros')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizaciones_productoras');
    }
};
