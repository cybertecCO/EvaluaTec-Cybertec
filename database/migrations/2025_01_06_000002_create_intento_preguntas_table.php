<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intento_preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intento_id')->constrained('intentos')->cascadeOnDelete();
            // Referencia informativa a la pregunta original (para trazar el
            // banco de origen), pero el intento NUNCA vuelve a leer esta
            // fila para calificar: usa la copia congelada de abajo.
            $table->foreignId('pregunta_id')->nullable()->constrained('preguntas')->nullOnDelete();
            $table->string('tipo_congelado');
            $table->text('pregunta_texto_congelado');
            $table->unsignedInteger('valor_congelado')->default(1);
            // [{id, texto, es_correcta}, ...] en el orden en que se muestran
            // al participante (ya barajado si orden_opciones_aleatorio).
            $table->json('opciones_congeladas');
            $table->unsignedInteger('orden');
            $table->timestamps();

            $table->unique(['intento_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intento_preguntas');
    }
};
