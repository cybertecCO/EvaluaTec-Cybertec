<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El login del participante ofrece "Recordarme", pero la tabla nunca tuvo
 * la columna remember_token que Laravel escribe en ese caso: marcar la
 * casilla daba un error 500 al iniciar sesión.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('participantes', 'remember_token')) {
            Schema::table('participantes', function (Blueprint $table) {
                $table->rememberToken()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('participantes', 'remember_token')) {
            Schema::table('participantes', function (Blueprint $table) {
                $table->dropColumn('remember_token');
            });
        }
    }
};
