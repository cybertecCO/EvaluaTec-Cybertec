<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La asignación "por segmento" (área/cargo/dependencia) de una evaluación
 * ahora compara contra el área real del participante (area_id) en vez de
 * texto libre. No hay datos existentes que migrar (esta tabla siempre se ha
 * llenado solo desde el formulario de asignación, nunca por seeders).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluacion_participante', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('participante_id')->constrained('areas')->nullOnDelete();
            $table->dropColumn('area');
        });
    }

    public function down(): void
    {
        Schema::table('evaluacion_participante', function (Blueprint $table) {
            $table->string('area')->nullable()->after('participante_id');
            $table->dropConstrainedForeignId('area_id');
        });
    }
};
