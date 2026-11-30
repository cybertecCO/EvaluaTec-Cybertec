<?php ($intentos = $intentosPorEvaluacion->get($evaluacion->id, collect())); ?>
<?php ($ultimoIntentoEnCurso = $intentos->firstWhere('estado', 'iniciado')); ?>
<?php ($usados = $intentos->whereIn('estado', ['entregado', 'vencido'])->count()); ?>
<?php ($maximo = $evaluacion->intentosMaximosPara(auth('participante')->user()->empresa_id)); ?>
<?php ($intentoAprobado = $intentos->first(fn ($i) => $i->resultado?->aprobado)); ?>
<?php ($aprobada = (bool) $intentoAprobado); ?>
<?php ($contenidoPendiente = $evaluacion->capacitacion && ! $evaluacion->capacitacion->contenidoObligatorioCompletoPara(auth('participante')->user())); ?>

<div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center justify-between">
    <div>
        <p class="text-sm font-medium"><?php echo e($evaluacion->nombre); ?></p>
        <p class="text-xs text-gray-500">
            <?php echo e($usados); ?> de <?php echo e($maximo); ?> intento(s) usados
            <?php if($aprobada): ?>
                · <span class="text-green-600 font-medium">Aprobada</span>
            <?php endif; ?>
        </p>
        <?php if($aprobada): ?>
            <?php if($intentoAprobado->certificado): ?>
                <a href="<?php echo e(route('participante.certificados.descargar', $intentoAprobado->certificado)); ?>"
                    class="inline-flex items-center gap-1 mt-1 text-xs text-cybertec-acento hover:underline">
                    <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/>
                    </svg>
                    Descargar diploma
                </a>
            <?php else: ?>
                <p class="text-xs text-gray-400 mt-1">Tu diploma se está generando, estará disponible en unos minutos.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if(! $aprobada && $contenidoPendiente): ?>
            <p class="text-xs text-yellow-700 mt-1">
                Debes ver la capacitación
                <a href="<?php echo e(route('participante.capacitaciones.show', $evaluacion->capacitacion)); ?>" class="font-medium underline">
                    "<?php echo e($evaluacion->capacitacion->nombre); ?>"
                </a>
                (videos y materiales obligatorios) antes de poder presentarla.
            </p>
        <?php endif; ?>
    </div>

    <?php if($aprobada): ?>
        
    <?php elseif($contenidoPendiente): ?>
        <span class="text-xs text-gray-400">Completa la capacitación primero</span>
    <?php elseif($ultimoIntentoEnCurso): ?>
        <a href="<?php echo e(route('participante.intentos.mostrar', $ultimoIntentoEnCurso)); ?>"
            class="bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-4 py-2 rounded-md">
            Continuar
        </a>
    <?php elseif($usados >= $maximo): ?>
        <span class="text-xs text-gray-400">Sin intentos disponibles</span>
    <?php else: ?>
        <a href="<?php echo e(route('participante.intentos.iniciar', $evaluacion)); ?>"
            class="bg-cybertec-acento hover:bg-cybertec-navy text-white text-sm px-4 py-2 rounded-md">
            <?php echo e($usados > 0 ? 'Reintentar' : 'Comenzar'); ?>

        </a>
    <?php endif; ?>
</div>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/evaluaciones/_tarjeta.blade.php ENDPATH**/ ?>