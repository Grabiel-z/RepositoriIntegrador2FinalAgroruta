<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('versiones_requisito', function (Blueprint $table) {
            $table->string('etapa_codigo')->nullable()->after('estado_catalogo');
            $table->string('etapa_nombre')->nullable()->after('etapa_codigo');
            $table->text('etapa_descripcion')->nullable()->after('etapa_nombre');
            $table->unsignedSmallInteger('orden_etapa')->nullable()->after('etapa_descripcion');
            $table->unsignedSmallInteger('orden_paso')->nullable()->after('orden_etapa');
        });
    }

    public function down(): void
    {
        Schema::table('versiones_requisito', function (Blueprint $table) {
            $table->dropColumn([
                'etapa_codigo',
                'etapa_nombre',
                'etapa_descripcion',
                'orden_etapa',
                'orden_paso',
            ]);
        });
    }
};
