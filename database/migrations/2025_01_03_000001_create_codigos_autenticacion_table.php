<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codigos_autenticacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->string('codigo_hash');
            $table->string('canal')->default('email'); // por ahora solo 'email'
            $table->string('estado')->default('pendiente'); // pendiente | usado | expirado
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->timestamp('expira_at');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['participante_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codigos_autenticacion');
    }
};
