<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_completo');
            $table->string('tipo_documento', 5); // CC, CE, PA, TI, NIT
            $table->string('numero_documento')->unique();
            $table->string('email');
            $table->foreignId('empresa_id')->constrained('empresas');
            $table->string('cargo')->nullable();
            $table->string('area')->nullable();
            $table->string('dependencia')->nullable();
            $table->string('estado')->default('activo'); // 'activo' | 'inactivo'
            $table->timestamps();

            $table->index(['empresa_id', 'estado']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participantes');
    }
};
