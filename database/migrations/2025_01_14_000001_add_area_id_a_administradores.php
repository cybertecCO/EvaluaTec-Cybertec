<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Área opcional para un usuario administrativo (solo tiene sentido para el
 * perfil "Usuario avanzado"/supervisor): nula = todas las áreas de su
 * empresa (comportamiento de siempre), asignada = solo informativa por
 * ahora, no restringe qué puede ver o gestionar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administradores', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('empresa_id')->constrained('areas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('administradores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
    }
};
