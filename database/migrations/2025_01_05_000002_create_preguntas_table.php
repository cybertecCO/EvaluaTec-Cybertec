<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banco_id')->constrained('bancos_preguntas')->cascadeOnDelete();
            $table->string('tipo'); // unica | multiple | verdadero_falso
            $table->text('enunciado');
            $table->string('imagen_path')->nullable();
            $table->unsignedInteger('valor')->default(1);
            $table->text('explicacion')->nullable();
            $table->string('categoria')->nullable();
            $table->string('dificultad')->nullable();
            $table->string('estado')->default('activa'); // activa | inactiva | archivada
            $table->timestamps();

            $table->index(['banco_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preguntas');
    }
};
