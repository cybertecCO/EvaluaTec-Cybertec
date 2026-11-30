<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cada empresa envía sus correos (diploma, resultado no aprobado) desde su
 * propia cuenta SMTP, en vez de un remitente global compartido: no hay
 * respaldo — si una empresa no configura esto, sus correos simplemente no
 * se envían (ver ServicioCorreoEmpresa y los jobs de correo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('smtp_host')->nullable()->after('email_contacto');
            $table->unsignedSmallInteger('smtp_puerto')->nullable()->after('smtp_host');
            $table->string('smtp_usuario')->nullable()->after('smtp_puerto');
            $table->text('smtp_password')->nullable()->after('smtp_usuario');
            $table->string('smtp_cifrado')->nullable()->after('smtp_password'); // tls|ssl
            $table->string('correo_remitente_nombre')->nullable()->after('smtp_cifrado');
            $table->string('correo_remitente_email')->nullable()->after('correo_remitente_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn([
                'smtp_host', 'smtp_puerto', 'smtp_usuario', 'smtp_password',
                'smtp_cifrado', 'correo_remitente_nombre', 'correo_remitente_email',
            ]);
        });
    }
};
