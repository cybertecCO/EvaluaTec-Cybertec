<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las capacitaciones dejan de ser contenido compartido asignable a varias
 * empresas (capacitacion_empresa) y pasan a pertenecer directamente a una
 * sola empresa, igual que ya funciona Area. Para lo que hoy está asignado a
 * más de una empresa, se la queda la primera empresa a la que fue asignada
 * (fila de menor id en capacitacion_empresa); las demás simplemente dejan
 * de verla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capacitaciones', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->after('empresa_id')->constrained('areas')->nullOnDelete();
        });

        $ganadoras = DB::table('capacitacion_empresa')
            ->select('capacitacion_id', DB::raw('MIN(id) as pivot_id'))
            ->groupBy('capacitacion_id')
            ->get();

        foreach ($ganadoras as $fila) {
            $pivot = DB::table('capacitacion_empresa')->where('id', $fila->pivot_id)->first();

            DB::table('capacitaciones')->where('id', $fila->capacitacion_id)->update([
                'empresa_id' => $pivot->empresa_id,
                'area_id' => $pivot->area_id,
            ]);
        }

        // Cualquier capacitación sin ninguna asignación previa (huérfana)
        // queda con la primera empresa activa, para que la columna pueda
        // hacerse NOT NULL sin perder filas.
        $empresaPorDefecto = DB::table('empresas')->orderBy('id')->value('id');

        if ($empresaPorDefecto) {
            DB::table('capacitaciones')->whereNull('empresa_id')->update(['empresa_id' => $empresaPorDefecto]);
        }

        Schema::table('capacitaciones', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable(false)->change();
        });

        Schema::dropIfExists('capacitacion_empresa');
    }

    public function down(): void
    {
        Schema::create('capacitacion_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capacitacion_id')->constrained('capacitaciones')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();

            $table->unique(['capacitacion_id', 'empresa_id']);
        });

        $capacitaciones = DB::table('capacitaciones')->whereNotNull('empresa_id')->get();

        foreach ($capacitaciones as $capacitacion) {
            DB::table('capacitacion_empresa')->insert([
                'capacitacion_id' => $capacitacion->id,
                'empresa_id' => $capacitacion->empresa_id,
                'area_id' => $capacitacion->area_id,
            ]);
        }

        Schema::table('capacitaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->dropConstrainedForeignId('empresa_id');
        });
    }
};
