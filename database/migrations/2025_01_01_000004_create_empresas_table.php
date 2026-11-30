<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nit')->unique();
            $table->string('direccion')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email_contacto')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('color_primario', 7)->nullable();
            $table->string('color_secundario', 7)->nullable();
            // 'activa' | 'inactiva' | 'archivada' — nunca se elimina físicamente
            // una empresa con historial (ver docs/ARQUITECTURA.md).
            $table->string('estado')->default('activa');
            $table->unsignedTinyInteger('porcentaje_aprobacion_default')->default(80);
            $table->timestamps();
            $table->softDeletes();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
