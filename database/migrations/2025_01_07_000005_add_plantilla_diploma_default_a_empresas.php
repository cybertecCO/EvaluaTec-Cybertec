<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * empresas.plantilla_diploma_default_id estaba en el diseño original
 * (docs/MODELO-DE-DATOS.md) pero se agrega hasta ahora porque depende de
 * que exista plantillas_diploma (Fase 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->foreignId('plantilla_diploma_default_id')
                ->nullable()
                ->after('color_secundario')
                ->constrained('plantillas_diploma')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropForeign(['plantilla_diploma_default_id']);
            $table->dropColumn('plantilla_diploma_default_id');
        });
    }
};
