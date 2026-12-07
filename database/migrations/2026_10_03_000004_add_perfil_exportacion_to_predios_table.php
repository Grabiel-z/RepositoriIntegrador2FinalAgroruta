<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predios', function (Blueprint $table) {
            $table->string('nombre_cientifico')->nullable()->after('cultivo');
            $table->string('presentacion')->default('fresco')->after('variedad');
            $table->string('uso_producto')->default('consumo')->after('presentacion');
            $table->string('pais_origen_codigo', 2)->default('PE')->after('distrito');
            $table->string('pais_destino_codigo', 2)->nullable()->after('mercado_destino');
            $table->string('partida_arancelaria', 20)->nullable()->after('pais_destino_codigo');
            $table->string('campana', 20)->nullable()->after('partida_arancelaria');
            $table->string('perfil_comprador_codigo', 40)->nullable()->after('perfil_comprador');
        });
    }

    public function down(): void
    {
        Schema::table('predios', function (Blueprint $table) {
            $table->dropColumn([
                'nombre_cientifico',
                'presentacion',
                'uso_producto',
                'pais_origen_codigo',
                'pais_destino_codigo',
                'partida_arancelaria',
                'campana',
                'perfil_comprador_codigo',
            ]);
        });
    }
};
