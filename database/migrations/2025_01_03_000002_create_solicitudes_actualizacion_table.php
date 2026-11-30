<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_actualizacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->string('tipo'); // correo_no_accesible | dato_incorrecto
            $table->text('detalle')->nullable();
            $table->string('estado')->default('pendiente'); // pendiente | atendida | rechazada
            $table->foreignId('atendido_por')->nullable()->constrained('administradores')->nullOnDelete();
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index(['estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_actualizacion');
    }
};
