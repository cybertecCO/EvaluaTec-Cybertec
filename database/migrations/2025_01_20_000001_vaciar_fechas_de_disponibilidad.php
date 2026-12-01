<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las capacitaciones y evaluaciones ya no se abren ni se cierran por fecha:
 * están disponibles mientras estén publicadas, y el tiempo límite es el plazo
 * de cada evaluación, contado por participante desde que la empieza (ver
 * 2025_01_19_000001_add_plazo_a_evaluaciones). Se vacían las fechas que
 * quedaron guardadas para que dejen de bloquear el acceso. Las columnas se
 * conservan (no se usan) para no romper datos ni auditorías previas.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('capacitaciones')->update(['fecha_inicio' => null, 'fecha_fin' => null]);
        DB::table('evaluaciones')->update(['fecha_inicio' => null, 'fecha_fin' => null]);
    }

    public function down(): void
    {
        // Irreversible: las fechas borradas no se pueden recuperar.
    }
};
