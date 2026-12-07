<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('versiones_requisito', function (Blueprint $table) {
            $table->json('documentos_organizacion')->nullable()->after('evidencias_esperadas');
        });

        Schema::table('documentos_requisito', function (Blueprint $table) {
            $table->string('tipo_documento_codigo', 80)->nullable()->after('titulo');
        });
    }

    public function down(): void
    {
        Schema::table('documentos_requisito', function (Blueprint $table) {
            $table->dropColumn('tipo_documento_codigo');
        });

        Schema::table('versiones_requisito', function (Blueprint $table) {
            $table->dropColumn('documentos_organizacion');
        });
    }
};
