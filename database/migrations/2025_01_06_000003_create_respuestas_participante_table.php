<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respuestas_participante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intento_id')->constrained('intentos')->cascadeOnDelete();
            $table->foreignId('intento_pregunta_id')->constrained('intento_preguntas')->cascadeOnDelete();
            // Selección única/verdadero-falso: un id. Selección múltiple:
            // varios ids serializados en opciones_seleccionadas.
            $table->unsignedBigInteger('opcion_seleccionada_id')->nullable();
            $table->json('opciones_seleccionadas')->nullable();
            $table->boolean('es_correcta')->default(false);
            $table->timestamps();

            $table->unique(['intento_pregunta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respuestas_participante');
    }
};
