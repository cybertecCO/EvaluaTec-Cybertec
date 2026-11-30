<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Materiales descargables de una capacitación: documentos, diapositivas
     * o fotografías subidas por el administrador. A diferencia de los
     * videos (reutilizables entre capacitaciones vía tabla pivote), cada
     * material pertenece directamente a una sola capacitación: es un
     * archivo subido específicamente para ella, no contenido de catálogo.
     */
    public function up(): void
    {
        Schema::create('materiales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capacitacion_id')->constrained('capacitaciones')->cascadeOnDelete();
            $table->string('titulo');
            $table->string('tipo'); // documento | diapositiva | foto (derivado de la extensión al subir)
            $table->string('archivo_path');
            $table->string('nombre_original');
            $table->string('extension', 10);
            $table->unsignedBigInteger('tamano_bytes');
            $table->boolean('obligatorio')->default(false);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materiales');
    }
};
