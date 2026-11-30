<?php $__env->startSection('titulo', 'Verificar diploma'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-sm font-semibold text-cybertec-navy mb-4 text-center">Verificar un diploma</h1>

    <form method="GET" action="<?php echo e(route('diplomas.verificar.buscar')); ?>" class="mb-6">
        <label class="block text-xs font-medium text-gray-700 mb-1">Código único del diploma</label>
        <div class="flex gap-2">
            <input type="text" name="codigo" value="<?php echo e($codigoBuscado); ?>" placeholder="EVT-XXXXXXXX"
                class="flex-1 rounded-md border-gray-300 font-mono text-sm uppercase focus:border-cybertec-blue focus:ring-cybertec-blue"
                autocapitalize="characters" autocomplete="off">
            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md shrink-0">
                Verificar
            </button>
        </div>
        <p class="text-xs text-gray-400 mt-1">El código está impreso en la parte inferior del diploma.</p>
    </form>

    <?php if($noEncontrado): ?>
        <div class="rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm mb-2">
            No encontramos ningún diploma con el código "<?php echo e($codigoBuscado); ?>". Revisa que esté bien escrito.
        </div>
    <?php endif; ?>

    <?php if($certificado): ?>
        <?php ($intento = $certificado->intento); ?>
        <?php ($resultado = $intento->resultado); ?>

        <div class="text-center mb-4">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                Diploma verificado
            </span>
        </div>

        <dl class="text-sm space-y-3">
            <div>
                <dt class="text-gray-500">Participante</dt>
                <dd class="font-medium"><?php echo e($intento->participante->nombre_completo); ?> (<?php echo e($intento->participante->documentoOculto()); ?>)</dd>
            </div>
            <div>
                <dt class="text-gray-500">Empresa</dt>
                <dd class="font-medium"><?php echo e($intento->empresaEnMomento->nombre); ?></dd>
            </div>
            <div>
                <dt class="text-gray-500">Evaluación</dt>
                <dd class="font-medium"><?php echo e($intento->evaluacion->nombre); ?></dd>
            </div>
            <div>
                <dt class="text-gray-500">Puntaje obtenido</dt>
                <dd class="font-medium"><?php echo e(rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.')); ?>%</dd>
            </div>
            <div>
                <dt class="text-gray-500">Fecha de emisión</dt>
                <dd class="font-medium"><?php echo e($certificado->generado_at->format('d/m/Y')); ?></dd>
            </div>
            <div>
                <dt class="text-gray-500">Código de verificación</dt>
                <dd class="font-mono text-xs"><?php echo e($certificado->codigo_unico); ?></dd>
            </div>
        </dl>
    <?php endif; ?>

    <p class="text-xs text-gray-400 mt-6 text-center">
        Este documento fue emitido por EVALUA-TEC, plataforma de capacitación de Cybertec SAS.
    </p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.publico', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/diplomas/verificar.blade.php ENDPATH**/ ?>