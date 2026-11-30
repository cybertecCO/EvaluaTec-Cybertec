<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bancos_preguntas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->foreignId('capacitacion_id')->nullable()->constrained('capacitaciones')->nullOnDelete();
            $table->string('estado')->default('activo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bancos_preguntas');
    }
};
