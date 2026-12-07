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
        Schema::table('users', function (Blueprint $table) {
            $table->string('dni', 12)->nullable()->unique()->after('email');
            $table->string('telefono', 20)->nullable()->after('dni');
            $table->string('unidad_productiva')->nullable()->after('telefono');
            $table->string('distrito')->nullable()->after('unidad_productiva');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['dni', 'telefono', 'unidad_productiva', 'distrito']);
        });
    }
};
