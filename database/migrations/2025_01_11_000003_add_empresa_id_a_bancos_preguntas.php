<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * bancos_preguntas nunca tuvo relación directa con una empresa (solo
 * llegaba indirectamente vía capacitacion_id o evaluaciones.banco_id). Se
 * infiere la empresa dueña en este orden: (1) la de su capacitacion_id, si
 * tiene una (ya migrada a empresa_id en la migración anterior); (2) si no,
 * la de la evaluación de menor id que lo use; (3) si tampoco, la primera
 * empresa activa. Si tras eso una evaluación queda apuntando a un banco de
 * OTRA empresa (banco compartido que "se lo quedó" otra), se duplica el
 * banco completo (con preguntas y opciones) bajo la empresa de esa
 * evaluación y se le re-apunta el banco_id — es una necesidad técnica para
 * no dejar una evaluación con un banco ajeno, no una reversión de la regla
 * de "una sola empresa se lo queda".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bancos_preguntas', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->cascadeOnDelete();
        });

        $bancos = DB::table('bancos_preguntas')->get();

        foreach ($bancos as $banco) {
            $empresaId = null;

            if ($banco->capacitacion_id) {
                $empresaId = DB::table('capacitaciones')->where('id', $banco->capacitacion_id)->value('empresa_id');
            }

            if (! $empresaId) {
                $empresaId = DB::table('evaluaciones')
                    ->where('banco_id', $banco->id)
                    ->orderBy('id')
                    ->value('empresa_id');
            }

            if (! $empresaId) {
                $empresaId = DB::table('empresas')->orderBy('id')->value('id');
            }

            if ($empresaId) {
                DB::table('bancos_preguntas')->where('id', $banco->id)->update(['empresa_id' => $empresaId]);
            }
        }

        Schema::table('bancos_preguntas', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable(false)->change();
        });

        // Evaluaciones cuyo banco terminó en otra empresa: duplicar el
        // banco (preguntas y opciones incluidas) bajo la empresa de la
        // evaluación, una sola vez por cada par (banco, empresa destino).
        $pares = DB::table('evaluaciones as e')
            ->join('bancos_preguntas as b', 'b.id', '=', 'e.banco_id')
            ->whereColumn('e.empresa_id', '!=', 'b.empresa_id')
            ->select('e.banco_id', 'e.empresa_id as empresa_destino')
            ->distinct()
            ->get();

        foreach ($pares as $par) {
            $bancoOriginal = DB::table('bancos_preguntas')->where('id', $par->banco_id)->first();

            $nuevoBancoId = DB::table('bancos_preguntas')->insertGetId([
                'nombre' => $bancoOriginal->nombre,
                'capacitacion_id' => null,
                'empresa_id' => $par->empresa_destino,
                'estado' => $bancoOriginal->estado,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $preguntas = DB::table('preguntas')->where('banco_id', $par->banco_id)->get();

            foreach ($preguntas as $pregunta) {
                $nuevaPreguntaId = DB::table('preguntas')->insertGetId([
                    'banco_id' => $nuevoBancoId,
                    'tipo' => $pregunta->tipo,
                    'enunciado' => $pregunta->enunciado,
                    'imagen_path' => $pregunta->imagen_path,
                    'valor' => $pregunta->valor,
                    'explicacion' => $pregunta->explicacion,
                    'categoria' => $pregunta->categoria,
                    'dificultad' => $pregunta->dificultad,
                    'estado' => $pregunta->estado,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $opciones = DB::table('opciones')->where('pregunta_id', $pregunta->id)->get();

                foreach ($opciones as $opcion) {
                    DB::table('opciones')->insert([
                        'pregunta_id' => $nuevaPreguntaId,
                        'texto' => $opcion->texto,
                        'es_correcta' => $opcion->es_correcta,
                        'orden' => $opcion->orden,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::table('evaluaciones')
                ->where('banco_id', $par->banco_id)
                ->where('empresa_id', $par->empresa_destino)
                ->update(['banco_id' => $nuevoBancoId]);
        }
    }

    public function down(): void
    {
        Schema::table('bancos_preguntas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
    }
};
