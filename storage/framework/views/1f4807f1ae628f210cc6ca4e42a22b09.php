<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('titulo', 'Panel administrativo'); ?> — <?php echo e(config('app.name')); ?></title>
    <?php echo $__env->make('partials.head-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="bg-gray-50 text-cybertec-graphite min-h-screen font-sans">

    <?php if(auth()->guard()->check()): ?>
    <?php
        // Orden pensado como flujo lógico de trabajo: primero se arma la
        // organización (empresa, áreas, participantes) y luego el contenido
        // que se les asigna (capacitaciones, banco de preguntas, evaluaciones,
        // plantillas de diploma), y por último la revisión de resultados
        // (informes) y la gestión de usuarios del panel.
        $navegacion = [
            ['ruta' => 'admin.dashboard', 'href' => route('admin.dashboard'), 'etiqueta' => 'Dashboard', 'icono' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>'],
            ['ruta' => 'admin.empresas.*', 'href' => route('admin.empresas.index'), 'etiqueta' => 'Empresas', 'icono' => '<path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M9 14h.01M15 10h.01M15 14h.01"/>'],
            ['ruta' => 'admin.areas.*', 'href' => route('admin.areas.index'), 'etiqueta' => 'Áreas', 'icono' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
            ['ruta' => 'admin.participantes.*', 'href' => route('admin.participantes.index'), 'etiqueta' => 'Participantes', 'icono' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9.5" r="2.3"/><path d="M3 20c0-3.1 2.6-5.3 6-5.3s6 2.2 6 5.3"/><path d="M14.8 15c2.5.3 4.2 2 4.2 4.6"/>'],
            ['ruta' => 'admin.capacitaciones.*', 'href' => route('admin.capacitaciones.index'), 'etiqueta' => 'Capacitaciones', 'icono' => '<circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/>'],
        ];
    ?>

    <input type="checkbox" id="sidebarToggle" class="hidden peer/sidebar">

    <aside class="fixed top-0 left-0 h-screen w-72 z-40 -translate-x-full peer-checked/sidebar:translate-x-0 md:translate-x-0 transition-transform duration-200 bg-gradient-to-b from-cybertec-navy to-[#0F1240] text-white flex flex-col shrink-0">
        <div class="px-6 py-6 border-b border-white/10">
            <a href="<?php echo e(route('admin.dashboard')); ?>" class="text-white">
                <?php echo $__env->make('partials.logo', ['clase' => 'h-9'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </a>
            <p class="text-[11px] uppercase tracking-widest text-white/40 mt-2">Panel administrativo</p>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm">
            <?php $__currentLoopData = $navegacion; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e($item['href']); ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                        <?php echo e(request()->routeIs($item['ruta']) ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo $item['icono']; ?></svg>
                    <span><?php echo e($item['etiqueta']); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewAny', \App\Models\BancoPreguntas::class)): ?>
                <a href="<?php echo e(route('admin.bancos-preguntas.index')); ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                        <?php echo e(request()->routeIs('admin.bancos-preguntas.*') ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9.5 9a2.5 2.5 0 115 .5c0 1.5-2.5 1.8-2.5 3.5"/><circle cx="12" cy="16.8" r="0.6" fill="currentColor" stroke="none"/>
                    </svg>
                    <span>Bancos de preguntas</span>
                </a>
            <?php endif; ?>

            <a href="<?php echo e(route('admin.evaluaciones.index')); ?>"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                    <?php echo e(request()->routeIs('admin.evaluaciones.*') ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3a1 1 0 011-1h4a1 1 0 011 1v1"/><path d="M9 13l2 2 4-4"/>
                </svg>
                <span>Evaluaciones</span>
            </a>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewAny', \App\Models\PlantillaDiploma::class)): ?>
                <a href="<?php echo e(route('admin.plantillas-diploma.index')); ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                        <?php echo e(request()->routeIs('admin.plantillas-diploma.*') ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="9" r="5"/><path d="M9 13.5L7 21l5-3 5 3-2-7.5"/>
                    </svg>
                    <span>Plantillas de diploma</span>
                </a>
            <?php endif; ?>

            <a href="<?php echo e(route('admin.informes.index')); ?>"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                    <?php echo e(request()->routeIs('admin.informes.*') ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 20V11M12 20V4M20 20v-7"/>
                </svg>
                <span>Informes</span>
            </a>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewAny', \App\Models\Administrador::class)): ?>
                <a href="<?php echo e(route('admin.administradores.index')); ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition
                        <?php echo e(request()->routeIs('admin.administradores.*') ? 'bg-white/10 text-white border-l-4 border-cybertec-amber pl-2 font-medium' : 'text-white/70 hover:bg-white/5 hover:text-white'); ?>">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l7 3v6c0 5-3.5 7.5-7 9-3.5-1.5-7-4-7-9V6z"/><path d="M9.5 12l1.8 1.8L15 10"/>
                    </svg>
                    <span>Usuarios</span>
                </a>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('admin.logout')); ?>" class="pt-1 mt-1 border-t border-white/10">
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

        <div class="px-4 py-4 border-t border-white/10 space-y-3">
            <?php echo $__env->make('partials.cybertec-badge', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <p class="text-xs text-white/60 truncate"><?php echo e(auth()->user()->nombre); ?> · <?php echo e(ucfirst(auth()->user()->rol?->nombre)); ?></p>
        </div>
    </aside>

    <label for="sidebarToggle" class="hidden peer-checked/sidebar:block fixed inset-0 bg-black/40 z-30 md:hidden"></label>

    <div class="md:pl-72 min-h-screen flex flex-col">
        <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-gray-200 px-4 md:px-8 py-3.5 flex items-center gap-3">
            <label for="sidebarToggle" class="md:hidden cursor-pointer text-cybertec-navy p-1 -ml-1">
                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </label>
            <h1 class="font-display font-semibold text-cybertec-navy text-lg"><?php echo $__env->yieldContent('titulo', 'Panel administrativo'); ?></h1>
        </header>

        <main class="flex-1 p-4 md:p-8 max-w-6xl w-full">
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

            <?php if($errors->any()): ?>
                <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('contenido'); ?>
        </main>

        <footer class="px-4 md:px-8 py-4 text-xs text-gray-400">
            EVALUA-TEC © <?php echo e(date('Y')); ?> — Cybertec SAS
        </footer>
    </div>
    <?php endif; ?>

    <?php if(auth()->guard()->guest()): ?>
        <main class="max-w-6xl mx-auto px-4 py-8">
            <?php echo $__env->yieldContent('contenido'); ?>
        </main>
    <?php endif; ?>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/layouts/admin.blade.php ENDPATH**/ ?>