<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla técnica (no estaba en el modelo de datos original de
 * docs/MODELO-DE-DATOS.md) necesaria para registrar, por participante y
 * video, el progreso reportado por el reproductor de YouTube y la
 * confirmación explícita exigida antes de habilitar la evaluación (ver
 * docs/ARQUITECTURA.md, límites de la IFrame Player API).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participante_video_progreso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->unsignedTinyInteger('porcentaje_maximo_reportado')->default(0);
            $table->boolean('confirmado')->default(false);
            $table->timestamp('confirmado_at')->nullable();
            $table->timestamps();

            $table->unique(['participante_id', 'video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participante_video_progreso');
    }
};
