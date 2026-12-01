<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Los diplomas dejan de guardarse en el servidor: se generan al momento y se
 * envían por correo (ver ServicioCertificados). Se borran los PDF que ya
 * estaban guardados para liberar espacio; el certificado (código único y
 * token de verificación) se conserva, así que la verificación y el QR siguen
 * funcionando y el diploma se puede volver a generar cuando haga falta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificados', function (Blueprint $table) {
            $table->string('pdf_path')->nullable()->change();
        });

        DB::table('certificados')->whereNotNull('pdf_path')->orderBy('id')->chunkById(200, function ($certificados) {
            foreach ($certificados as $certificado) {
                Storage::disk('privado')->delete($certificado->pdf_path);
            }

            DB::table('certificados')->whereIn('id', $certificados->pluck('id'))->update(['pdf_path' => null]);
        });
    }

    public function down(): void
    {
        // Irreversible: los PDF borrados se pueden volver a generar, no recuperar.
    }
};
