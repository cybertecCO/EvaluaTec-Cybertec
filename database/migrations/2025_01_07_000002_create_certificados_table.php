<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intento_id')->unique()->constrained('intentos')->cascadeOnDelete();
            $table->foreignId('plantilla_id_usada')->constrained('plantillas_diploma')->restrictOnDelete();
            $table->string('codigo_unico')->unique();
            // Ruta dentro del disco privado 'diplomas' (fuera de public/, ver
            // config/filesystems.php); nunca se sirve directo por URL.
            $table->string('pdf_path');
            $table->string('token_publico')->unique();
            $table->timestamp('generado_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificados');
    }
};
