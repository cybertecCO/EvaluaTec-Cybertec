<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $empresasSinArea = DB::table('capacitaciones')
            ->whereNull('area_id')
            ->distinct()
            ->pluck('empresa_id');

        foreach ($empresasSinArea as $empresaId) {
            $areaId = DB::table('areas')
                ->where('empresa_id', $empresaId)
                ->orderBy('id')
                ->value('id');

            if (! $areaId) {
                $areaId = DB::table('areas')->insertGetId([
                    'empresa_id' => $empresaId,
                    'nombre' => 'General',
                    'estado' => 'activa',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('capacitaciones')
                ->where('empresa_id', $empresaId)
                ->whereNull('area_id')
                ->update(['area_id' => $areaId]);
        }

        Schema::table('capacitaciones', function (Blueprint $table) {
            // 1. Eliminamos la llave foránea conflictiva con SET NULL
            $table->dropForeign(['area_id']);

            // 2. Modificamos la columna para que sea NOT NULL
            $table->foreignId('area_id')->nullable(false)->change();

            // 3. Volvemos a crear la llave foránea adaptada a NOT NULL
            $table->foreign('area_id')->references('id')->on('areas')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('capacitaciones', function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->foreignId('area_id')->nullable()->change();
            $table->foreign('area_id')->references('id')->on('areas')->nullOnDelete();
        });
    }
};
