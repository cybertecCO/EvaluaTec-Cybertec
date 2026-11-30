<?php $__env->startSection('titulo', 'Mi panel'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-cybertec-acento to-cybertec-navy text-white p-6 mb-6">
        <img src="https://images.pexels.com/photos/3184357/pexels-photo-3184357.jpeg?auto=compress&cs=tinysrgb&w=1200"
             alt="Persona formándose en línea"
             class="absolute inset-0 w-full h-full object-cover opacity-20">
        <div class="absolute inset-0 bg-gradient-to-r from-cybertec-acento via-cybertec-acento/80 to-transparent"></div>
        <div class="relative z-10">
            <h1 class="font-display text-xl font-bold">Hola, <?php echo e(explode(' ', $participante->nombre_completo)[0]); ?> 👋</h1>
            <p class="text-white/70 text-sm mt-1">Este es tu espacio de capacitación en <?php echo e($participante->empresa->nombre); ?>.</p>
        </div>
    </div>

    <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Mi información</h2>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <dl class="text-sm space-y-2">
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <dt class="text-gray-500">Nombre</dt>
                <dd class="font-medium"><?php echo e($participante->nombre_completo); ?></dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <dt class="text-gray-500">Documento</dt>
                <dd class="font-medium"><?php echo e($participante->tipo_documento); ?> <?php echo e($participante->numero_documento); ?></dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <dt class="text-gray-500">Correo</dt>
                <dd class="font-medium"><?php echo e($participante->email); ?></dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-gray-500">Empresa</dt>
                <dd class="font-medium"><?php echo e($participante->empresa->nombre); ?></dd>
            </div>
        </dl>
    </div>

    <a href="<?php echo e(route('participante.capacitaciones.index')); ?>"
       class="inline-flex items-center gap-2 mt-6 bg-cybertec-acento hover:bg-cybertec-navy transition text-white text-sm px-4 py-2.5 rounded-lg shadow-sm">
        Ver mis capacitaciones
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </a>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.participante', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/panel.blade.php ENDPATH**/ ?>