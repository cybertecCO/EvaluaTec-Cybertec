<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reemplaza el campo "area" de texto libre por un catálogo real (tabla
 * areas), categorizable y propio de cada empresa. Antes de borrar la
 * columna vieja, migra cada valor de texto ya existente a un registro de
 * Area (agrupado por empresa) y enlaza participantes.area_id a él, para no
 * perder los datos ya cargados (demo o reales).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participantes', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('area')->constrained('areas')->nullOnDelete();
        });

        $filas = DB::table('participantes')
            ->select('empresa_id', 'area')
            ->whereNotNull('area')
            ->where('area', '!=', '')
            ->distinct()
            ->get();

        foreach ($filas as $fila) {
            DB::table('areas')->updateOrInsert(
                ['empresa_id' => $fila->empresa_id, 'nombre' => $fila->area],
                ['estado' => 'activa', 'created_at' => now(), 'updated_at' => now()]
            );

            $idArea = DB::table('areas')
                ->where('empresa_id', $fila->empresa_id)
                ->where('nombre', $fila->area)
                ->value('id');

            DB::table('participantes')
                ->where('empresa_id', $fila->empresa_id)
                ->where('area', $fila->area)
                ->update(['area_id' => $idArea]);
        }

        Schema::table('participantes', function (Blueprint $table) {
            $table->dropColumn('area');
        });
    }

    public function down(): void
    {
        Schema::table('participantes', function (Blueprint $table) {
            $table->string('area')->nullable()->after('cargo');
        });

        $participantes = DB::table('participantes')
            ->join('areas', 'areas.id', '=', 'participantes.area_id')
            ->select('participantes.id', 'areas.nombre')
            ->get();

        foreach ($participantes as $participante) {
            DB::table('participantes')->where('id', $participante->id)->update(['area' => $participante->nombre]);
        }

        Schema::table('participantes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
    }
};
