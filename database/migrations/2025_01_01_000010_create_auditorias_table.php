<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type')->nullable(); // App\Models\Administrador, App\Models\Participante...
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('accion'); // crear, actualizar, archivar, login, login_fallido, ...
            $table->string('entidad'); // 'empresa', 'administrador', ...
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->json('datos_previos')->nullable();
            $table->json('datos_nuevos')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entidad', 'entidad_id']);
            $table->index(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
