<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargas_directas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('operacion');
            $table->string('tipo');
            $table->unsignedBigInteger('paso_id');
            $table->timestamps();
            $table->unique(['user_id', 'operacion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargas_directas');
    }
};
