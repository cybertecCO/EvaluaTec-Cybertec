<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Duración del video en segundos (la reporta el reproductor la primera vez).
 * Con ella el servidor puede rechazar avances imposibles: el porcentaje visto
 * no puede crecer más rápido que el tiempo real (ver VideoProgresoController).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->unsignedInteger('duracion_segundos')->nullable()->after('porcentaje_minimo_reproduccion');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn('duracion_segundos');
        });
    }
};
