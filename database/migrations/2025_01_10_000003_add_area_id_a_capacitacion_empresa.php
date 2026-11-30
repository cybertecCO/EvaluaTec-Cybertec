<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * area_id nula = la capacitación queda asignada a toda la empresa (igual que
 * antes); con un valor, queda restringida a esa área dentro de esa empresa.
 * Compatible con todo lo ya asignado (nunca cambia una fila existente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capacitacion_empresa', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('empresa_id')->constrained('areas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('capacitacion_empresa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
    }
};
