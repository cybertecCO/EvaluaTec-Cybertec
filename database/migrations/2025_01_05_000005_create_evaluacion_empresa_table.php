<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluacion_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluaciones')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->string('estado')->default('activa');
            $table->unsignedTinyInteger('porcentaje_aprobacion')->nullable();
            $table->unsignedInteger('intentos_maximos')->nullable();
            $table->unsignedBigInteger('plantilla_diploma_id')->nullable();
            $table->text('instrucciones_particulares')->nullable();
            $table->timestamps();

            $table->unique(['evaluacion_id', 'empresa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluacion_empresa');
    }
};
