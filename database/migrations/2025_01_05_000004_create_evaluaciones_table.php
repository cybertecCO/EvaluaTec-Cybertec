<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluaciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('categoria')->nullable();
            $table->foreignId('capacitacion_id')->nullable()->constrained('capacitaciones')->nullOnDelete();
            $table->foreignId('banco_id')->constrained('bancos_preguntas')->restrictOnDelete();
            $table->unsignedInteger('numero_preguntas_mostradas');
            $table->unsignedTinyInteger('porcentaje_aprobacion')->default(80);
            $table->unsignedInteger('intentos_maximos')->default(1);
            $table->unsignedInteger('tiempo_limite_minutos')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->string('estado')->default('borrador'); // borrador|publicada|pausada|cerrada|archivada
            $table->boolean('orden_preguntas_aleatorio')->default(true);
            $table->boolean('orden_opciones_aleatorio')->default(true);
            $table->boolean('permite_regresar')->default(false);
            $table->boolean('mostrar_puntaje')->default(true);
            $table->boolean('mostrar_respuestas_correctas')->default(false);
            // La FK real a plantillas_diploma se agrega en la Fase 7, cuando
            // esa tabla exista. Por ahora es solo un id de referencia.
            $table->unsignedBigInteger('plantilla_diploma_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones');
    }
};
