<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluacion_participante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluaciones')->cascadeOnDelete();
            // Asignación directa a un participante puntual, o segmentada por
            // área/cargo/dependencia dentro de la empresa (participante_id
            // queda null en ese caso).
            $table->foreignId('participante_id')->nullable()->constrained('participantes')->cascadeOnDelete();
            $table->string('area')->nullable();
            $table->string('cargo')->nullable();
            $table->string('dependencia')->nullable();
            $table->boolean('obligatorio')->default(true);
            $table->timestamps();

            $table->index(['evaluacion_id', 'participante_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluacion_participante');
    }
};
