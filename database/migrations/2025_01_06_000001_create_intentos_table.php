<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluaciones')->restrictOnDelete();
            $table->foreignId('participante_id')->constrained('participantes')->restrictOnDelete();
            // Empresa del participante en el momento del intento: se congela
            // aquí porque un participante puede cambiar de empresa después
            // (ver participante_historial) y el resultado histórico no debe
            // moverse con él.
            $table->foreignId('empresa_id_en_momento')->constrained('empresas')->restrictOnDelete();
            $table->unsignedInteger('numero_intento');
            $table->string('estado')->default('iniciado'); // iniciado|entregado|vencido
            $table->timestamp('iniciado_at');
            $table->timestamp('entregado_at')->nullable();
            $table->string('ip')->nullable();
            $table->timestamps();

            $table->index(['participante_id', 'evaluacion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos');
    }
};
