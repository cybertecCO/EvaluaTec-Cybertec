<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('titulo', 'Mi panel'); ?> — EVALUA-TEC</title>
    <?php echo $__env->make('partials.head-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="bg-gray-50 text-cybertec-graphite min-h-screen font-sans">

    <?php
        $navegacionParticipante = [
            ['ruta' => 'participante.panel', 'href' => route('participante.panel'), 'etiqueta' => 'Mi información', 'icono' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/>'],
            ['ruta' => 'participante.capacitaciones.*', 'href' => route('participante.capacitaciones.index'), 'etiqueta' => 'Mis capacitaciones', 'icono' => '<circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/>'],
            ['ruta' => 'participante.evaluaciones.*', 'href' => route('participante.evaluaciones.index'), 'etiqueta' => 'Mis evaluaciones', 'icono' => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 011-1h4a1 1 0 011 1v1"/><path d="M9 13l2 2 4-4"/>'],
            ['ruta' => 'participante.certificados.*', 'href' => route('participante.certificados.index'), 'etiqueta' => 'Mis diplomas', 'icono' => '<circle cx="12" cy="8" r="5"/><path d="M8.5 12.5L7 21l5-2.5L17 21l-1.5-8.5"/>'],
        ];
    ?>

    <input type="checkbox" id="sidebarToggle" class="hidden peer/sidebar">

    <aside class="fixed top-0 left-0 h-screen w-72 z-40 -translate-x-full peer-checked/sidebar:translate-x-0 md:translate-x-0 transition-transform duration-200 bg-gradient-to-b from-cybertec-acento to-cybertec-navy text-white flex flex-col shrink-0">
        <div class="px-6 py-6 border-b border-white/10">
            <a href="<?php echo e(route('participante.panel')); ?>" class="text-white">
                <?php echo $__env->make('partials.logo', ['clase' => 'h-9'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </a>
            <p class="text-[11px] uppercase tracking-widest text-white/40 mt-2">Portal del participante</p>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm">
            <?php $__currentLoopData = $navegacionParticipante; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e($item['href']); ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                        <?php echo e(request()->routeIs($item['ruta']) ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo $item['icono']; ?></svg>
                    <span><?php echo e($item['etiqueta']); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <form method="POST" action="<?php echo e(route('participante.salir')); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg transition text-white/70 hover:bg-white/5 hover:text-cybertec-amber">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>
                    </svg>
                    <span>Salir</span>
                </button>
            </form>
        </nav>

        <div class="px-4 py-4 border-t border-white/10">
            <?php echo $__env->make('partials.cybertec-badge', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </aside>

    <label for="sidebarToggle" class="hidden peer-checked/sidebar:block fixed inset-0 bg-black/40 z-30 md:hidden"></label>

    <div class="md:pl-72 min-h-screen flex flex-col">
        <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-gray-200 px-4 md:px-8 py-3.5 flex items-center gap-3">
            <label for="sidebarToggle" class="md:hidden cursor-pointer text-cybertec-acento p-1 -ml-1">
                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </label>
            <h1 class="font-display font-semibold text-cybertec-acento text-lg"><?php echo $__env->yieldContent('titulo', 'Mi panel'); ?></h1>
        </header>

        <main class="flex-1 p-4 md:p-8 max-w-4xl w-full">
            <?php if(session('exito')): ?>
                <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">
                    <?php echo e(session('exito')); ?>

                </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
                <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                    <?php echo e(session('error')); ?>

                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('contenido'); ?>
        </main>

        <footer class="px-4 md:px-8 py-4 text-xs text-gray-400">
            EVALUA-TEC © <?php echo e(date('Y')); ?> — Cybertec SAS
        </footer>
    </div>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/layouts/participante.blade.php ENDPATH**/ ?>