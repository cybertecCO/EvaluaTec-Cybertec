<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A diferencia de un video (con "% reproducido"), un material (documento,
 * diapositiva o foto) no tiene una noción de avance parcial: o se abrió/
 * descargó, o no. Se registra el momento en que el participante lo vio por
 * primera vez, usado para exigir los materiales obligatorios de una
 * capacitación antes de habilitar su evaluación (ver
 * Capacitacion::materialesObligatoriosVistosPara()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participante_material_progreso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materiales')->cascadeOnDelete();
            $table->timestamp('visto_at')->nullable();
            $table->timestamps();

            $table->unique(['participante_id', 'material_id'], 'part_mat_prog_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participante_material_progreso');
    }
};
