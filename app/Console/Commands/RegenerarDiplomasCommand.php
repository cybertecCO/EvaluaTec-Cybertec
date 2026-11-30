<?php

namespace App\Console\Commands;

use App\Models\Certificado;
use App\Services\Certificados\ServicioCertificados;
use Illuminate\Console\Command;

/**
 * Vuelve a generar el PDF de cada diploma ya emitido con la plantilla
 * actualmente activa (sin cambiar código único, token público ni pdf_path),
 * para que un rediseño de plantilla se refleje también en los diplomas que
 * ya se habían entregado antes del cambio.
 */
class RegenerarDiplomasCommand extends Command
{
    protected $signature = 'diplomas:regenerar';

    protected $description = 'Regenera el PDF de todos los diplomas emitidos con la plantilla de diploma actualmente activa';

    public function handle(ServicioCertificados $servicioCertificados): int
    {
        $certificados = Certificado::all();
        $total = $certificados->count();

        if ($total === 0) {
            $this->info('No hay diplomas emitidos para regenerar.');

            return self::SUCCESS;
        }

        $barra = $this->output->createProgressBar($total);
        $fallidos = [];

        foreach ($certificados as $certificado) {
            try {
                $servicioCertificados->regenerarPdf($certificado);
            } catch (\Throwable $e) {
                $fallidos[] = "#{$certificado->id} ({$certificado->codigo_unico}): {$e->getMessage()}";
            }

            $barra->advance();
        }

        $barra->finish();
        $this->newLine(2);

        $exitosos = $total - count($fallidos);
        $this->info("Regenerados {$exitosos} de {$total} diplomas.");

        if ($fallidos) {
            $this->error('Fallaron: ');
            foreach ($fallidos as $mensaje) {
                $this->line(" - {$mensaje}");
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
