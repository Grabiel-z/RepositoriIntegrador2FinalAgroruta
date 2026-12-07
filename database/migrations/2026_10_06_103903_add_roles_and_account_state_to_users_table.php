<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('rol')->default('agricultor')->index();
            $table->string('estado_cuenta')->default('activo')->index();
            $table->timestamp('suspendido_en')->nullable();
            $table->text('motivo_suspension')->nullable();
            $table->timestamp('invitado_en')->nullable();
        });
        Schema::table('versiones_requisito', function (Blueprint $table): void {
            $table->foreignId('publicado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('publicado_en')->nullable();
            $table->text('motivo_publicacion')->nullable();
        });
        Schema::table('fuentes_regulatorias', function (Blueprint $table): void {
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fuentes_regulatorias', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('revisado_por');
        });
        Schema::table('versiones_requisito', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('publicado_por');
            $table->dropColumn(['publicado_en', 'motivo_publicacion']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['rol']);
            $table->dropIndex(['estado_cuenta']);
            $table->dropColumn(['rol', 'estado_cuenta', 'suspendido_en', 'motivo_suspension', 'invitado_en']);
        });
    }
};
