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
        Schema::create('predios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nombre_unidad');
            $table->string('cultivo');
            $table->string('variedad');
            $table->decimal('hectareas', 8, 2);
            $table->string('departamento')->default('Piura');
            $table->string('provincia')->default('Morropón');
            $table->string('distrito')->default('Chulucanas');
            $table->string('mercado_destino');
            $table->string('perfil_comprador');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('predios');
    }
};
