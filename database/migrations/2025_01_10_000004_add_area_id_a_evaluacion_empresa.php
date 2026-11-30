<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mismo criterio que capacitacion_empresa.area_id: nula = toda la empresa,
 * con valor = solo esa área. Ver EvaluacionEmpresa y Evaluacion::empresas().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluacion_empresa', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('empresa_id')->constrained('areas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('evaluacion_empresa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
    }
};
