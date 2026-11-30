<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_correos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo'); // aprobacion|no_aprobacion|otp|otro
            $table->foreignId('intento_id')->nullable()->constrained('intentos')->nullOnDelete();
            $table->foreignId('participante_id')->nullable()->constrained('participantes')->nullOnDelete();
            $table->string('destinatario');
            $table->string('estado')->default('pendiente'); // pendiente|enviado|fallido
            $table->unsignedInteger('intentos_envio')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_correos');
    }
};
