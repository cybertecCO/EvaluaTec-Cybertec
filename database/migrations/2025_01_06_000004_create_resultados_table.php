<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intento_id')->unique()->constrained('intentos')->cascadeOnDelete();
            $table->unsignedInteger('preguntas_totales');
            $table->unsignedInteger('correctas');
            $table->unsignedInteger('incorrectas');
            $table->unsignedInteger('puntaje');
            $table->decimal('porcentaje', 5, 2);
            $table->boolean('aprobado');
            $table->unsignedInteger('duracion_segundos');
            $table->timestamps();

            $table->index('aprobado');
            $table->index('porcentaje');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultados');
    }
};
