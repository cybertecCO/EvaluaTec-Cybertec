<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_diploma', function (Blueprint $table) {
            $table->id();
            // null = plantilla global de Cybertec, usada por defecto.
            $table->foreignId('empresa_id')->nullable()->constrained('empresas')->nullOnDelete();
            $table->string('nombre');
            // {"html": "<html con marcadores {{nombre_participante}} ...>",
            //  "orientacion": "landscape|portrait"}. Se renderiza con
            // str_replace (no Blade) para no tener que compilar HTML
            // proveniente de configuración como si fuera plantilla de la
            // aplicación (ver ServicioCertificados).
            $table->json('html_o_config');
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plantillas_diploma');
    }
};
