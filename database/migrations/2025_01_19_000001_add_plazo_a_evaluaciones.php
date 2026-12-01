<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plazo para presentar una evaluación, contado POR PARTICIPANTE desde su
 * primer intento (ver Evaluacion::vencimientoPlazoPara()). Reemplaza en el
 * formulario a fecha_inicio/fecha_fin (que solo admitían días completos y eran
 * iguales para todos). Esas columnas se conservan para no alterar las
 * evaluaciones existentes: se vacían cuando la evaluación se vuelve a guardar.
 *
 * No confundir con tiempo_limite_minutos: ese es el cronómetro DENTRO de un
 * intento (cuánto dura el examen una vez empezado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->unsignedInteger('plazo_cantidad')->nullable()->after('tiempo_limite_minutos');
            $table->string('plazo_unidad', 10)->nullable()->after('plazo_cantidad');
        });
    }

    public function down(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->dropColumn(['plazo_cantidad', 'plazo_unidad']);
        });
    }
};
