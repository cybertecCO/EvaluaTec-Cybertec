<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un participante deja de tener una sola área (columna participantes.area_id)
 * y pasa a poder pertenecer a varias, vía la tabla pivote area_participante.
 * Antes de borrar la columna vieja, migra cada área ya asignada a una fila
 * de la pivote para no perder los datos ya cargados (demo o reales).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_participante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['area_id', 'participante_id']);
        });

        DB::table('participantes')
            ->whereNotNull('area_id')
            ->orderBy('id')
            ->select('id', 'area_id')
            ->chunk(500, function ($participantes) {
                $ahora = now();

                DB::table('area_participante')->insert(
                    $participantes->map(fn ($p) => [
                        'area_id' => $p->area_id,
                        'participante_id' => $p->id,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ])->all()
                );
            });

        Schema::table('participantes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
    }

    public function down(): void
    {
        Schema::table('participantes', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
        });

        // Un participante pudo haber quedado con varias áreas: al volver a
        // una sola columna, cada uno se queda solo con la primera (no hay
        // forma de conservarlas todas en ese esquema viejo).
        DB::table('area_participante')->orderBy('id')->get()->groupBy('participante_id')
            ->each(function ($filas, $participanteId) {
                DB::table('participantes')->where('id', $participanteId)->update(['area_id' => $filas->first()->area_id]);
            });

        Schema::dropIfExists('area_participante');
    }
};
