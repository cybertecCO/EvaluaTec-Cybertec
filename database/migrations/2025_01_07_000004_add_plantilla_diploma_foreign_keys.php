<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * En las Fases 5 y 6, evaluaciones.plantilla_diploma_id y
 * evaluacion_empresa.plantilla_diploma_id se crearon como simples columnas
 * de id (sin FK) porque la tabla plantillas_diploma todavía no existía.
 * Ahora que existe (Fase 7), se agrega la restricción real.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->foreign('plantilla_diploma_id')
                ->references('id')->on('plantillas_diploma')
                ->nullOnDelete();
        });

        Schema::table('evaluacion_empresa', function (Blueprint $table) {
            $table->foreign('plantilla_diploma_id')
                ->references('id')->on('plantillas_diploma')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->dropForeign(['plantilla_diploma_id']);
        });

        Schema::table('evaluacion_empresa', function (Blueprint $table) {
            $table->dropForeign(['plantilla_diploma_id']);
        });
    }
};
