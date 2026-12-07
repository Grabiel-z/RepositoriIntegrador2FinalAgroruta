<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('privacidad_version', 80)->nullable();
            $table->string('privacidad_aviso_hash', 64)->nullable();
            $table->timestamp('privacidad_aceptada_en')->nullable();
            $table->timestamp('privacidad_revocada_en')->nullable();
        });
        Schema::create('consentimientos_privacidad', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('version', 80);
            $table->string('aviso_hash', 64);
            $table->string('accion', 20);
            $table->json('aviso_snapshot');
            $table->timestamp('registrado_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentimientos_privacidad');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['privacidad_version', 'privacidad_aviso_hash', 'privacidad_aceptada_en', 'privacidad_revocada_en']));
    }
};
