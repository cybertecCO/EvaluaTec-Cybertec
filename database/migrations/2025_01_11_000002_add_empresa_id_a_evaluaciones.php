<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mismo criterio que capacitaciones (ver 2025_01_11_000001): la evaluación
 * pasa a pertenecer a una sola empresa. Como evaluacion_empresa también
 * traía sobreescrituras por empresa, se copian a las columnas base de la
 * evaluación (que ya existían) antes de borrar el pivote, para no perder la
 * personalización que ya tenía la empresa ganadora.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->after('empresa_id')->constrained('areas')->nullOnDelete();
        });

        $ganadoras = DB::table('evaluacion_empresa')
            ->select('evaluacion_id', DB::raw('MIN(id) as pivot_id'))
            ->groupBy('evaluacion_id')
            ->get();

        foreach ($ganadoras as $fila) {
            $pivot = DB::table('evaluacion_empresa')->where('id', $fila->pivot_id)->first();

            $datos = [
                'empresa_id' => $pivot->empresa_id,
                'area_id' => $pivot->area_id,
            ];

            if ($pivot->porcentaje_aprobacion !== null) {
                $datos['porcentaje_aprobacion'] = $pivot->porcentaje_aprobacion;
            }
            if ($pivot->intentos_maximos !== null) {
                $datos['intentos_maximos'] = $pivot->intentos_maximos;
            }
            if ($pivot->plantilla_diploma_id !== null) {
                $datos['plantilla_diploma_id'] = $pivot->plantilla_diploma_id;
            }
            if ($pivot->fecha_inicio !== null) {
                $datos['fecha_inicio'] = $pivot->fecha_inicio;
            }
            if ($pivot->fecha_fin !== null) {
                $datos['fecha_fin'] = $pivot->fecha_fin;
            }

            DB::table('evaluaciones')->where('id', $fila->evaluacion_id)->update($datos);
        }

        $empresaPorDefecto = DB::table('empresas')->orderBy('id')->value('id');

        if ($empresaPorDefecto) {
            DB::table('evaluaciones')->whereNull('empresa_id')->update(['empresa_id' => $empresaPorDefecto]);
        }

        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable(false)->change();
        });

        Schema::dropIfExists('evaluacion_empresa');
    }

    public function down(): void
    {
        Schema::create('evaluacion_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluaciones')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->string('estado')->default('activa');
            $table->unsignedTinyInteger('porcentaje_aprobacion')->nullable();
            $table->unsignedInteger('intentos_maximos')->nullable();
            $table->unsignedBigInteger('plantilla_diploma_id')->nullable();
            $table->text('instrucciones_particulares')->nullable();
            $table->timestamps();

            $table->unique(['evaluacion_id', 'empresa_id']);
        });

        $evaluaciones = DB::table('evaluaciones')->whereNotNull('empresa_id')->get();

        foreach ($evaluaciones as $evaluacion) {
            DB::table('evaluacion_empresa')->insert([
                'evaluacion_id' => $evaluacion->id,
                'empresa_id' => $evaluacion->empresa_id,
                'area_id' => $evaluacion->area_id,
                'estado' => 'activa',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->dropConstrainedForeignId('empresa_id');
        });
    }
};
