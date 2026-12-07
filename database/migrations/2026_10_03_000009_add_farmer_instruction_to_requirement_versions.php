<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('versiones_requisito', function (Blueprint $table) {
            $table->json('instruccion_productor')->nullable()->after('documentos_organizacion');
        });
    }

    public function down(): void
    {
        Schema::table('versiones_requisito', function (Blueprint $table) {
            $table->dropColumn('instruccion_productor');
        });
    }
};
