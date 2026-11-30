<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar — <?php echo e(config('app.name')); ?></title>
    <?php echo $__env->make('partials.head-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="bg-gray-50 text-cybertec-graphite min-h-screen font-sans">

    <div class="min-h-screen grid lg:grid-cols-2">
        
        <div class="relative hidden lg:flex flex-col justify-between bg-gradient-to-br from-[#0A4842] via-cybertec-acento to-cybertec-navy text-white p-10 overflow-hidden">
            <img src="https://images.pexels.com/photos/373543/pexels-photo-373543.jpeg?auto=compress&cs=tinysrgb&w=1400"
                 alt="Flujo de datos digitales futurista"
                 class="absolute inset-0 w-full h-full object-cover opacity-20 mix-blend-luminosity">
            <div class="absolute inset-0 bg-gradient-to-t from-cybertec-navy via-cybertec-acento/85 to-cybertec-acento/40"></div>
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 w-80 h-80 rounded-full bg-cybertec-amber/15 blur-3xl"></div>

            <div class="relative z-10">
                <div class="text-white">
                    <?php echo $__env->make('partials.logo', ['clase' => 'h-11'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
                <p class="text-[11px] uppercase tracking-widest text-white/40 mt-3">Portal del participante</p>
            </div>

            <div class="relative z-10 max-w-md">
                <h2 class="font-display text-3xl font-bold leading-tight mb-3">
                    Tu formación, tus <span class="text-cybertec-amber">diplomas verificables</span>
                </h2>
                <p class="text-white/70 text-sm leading-relaxed">
                    Consulta tus capacitaciones, presenta evaluaciones y descarga tus diplomas al instante, desde cualquier lugar.
                </p>
            </div>

            <div class="relative z-10">
                <?php echo $__env->make('partials.cybertec-badge', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>

        
        <div class="flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm">
                <div class="text-center mb-8 lg:hidden text-cybertec-acento">
                    <?php echo $__env->make('partials.logo', ['clase' => 'h-10 mx-auto'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>

                <div class="bg-white rounded-2xl shadow-xl shadow-cybertec-acento/10 border border-gray-100 p-8">
                    <h1 class="text-xl font-display font-semibold text-cybertec-acento mb-1">Ingresar</h1>
                    <p class="text-sm text-gray-500 mb-6">Usa el número de documento y la contraseña que te asignó tu administrador.</p>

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

                    <form method="POST" action="<?php echo e(route('participante.login.intento')); ?>" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="numero_documento">Número de documento</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="4" width="16" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M7 16c0-1.7 1.3-3 3-3s3 1.3 3 3"/><path d="M14 9h3M14 12h3"/>
                                    </svg>
                                </span>
                                <input id="numero_documento" name="numero_documento" type="text" required autofocus
                                    value="<?php echo e(old('numero_documento')); ?>"
                                    class="w-full pl-10 focus:border-cybertec-acento" placeholder="1000000000">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="password">Contraseña</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>
                                    </svg>
                                </span>
                                <input id="password" name="password" type="password" required
                                    class="w-full pl-10 pr-10 focus:border-cybertec-acento" placeholder="••••••••">
                                <button type="button" onclick="const p=document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-cybertec-acento">
                                    <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                            <p class="text-xs text-gray-400 mt-1">
                                ¿Es tu primer ingreso? Tu contraseña inicial es tu número de documento.
                            </p>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-600">
                            <input type="checkbox" name="recordar" class="rounded border-gray-300">
                            Recordarme
                        </label>
                        <button type="submit"
                            class="w-full bg-cybertec-acento hover:bg-cybertec-navy transition text-white rounded-lg py-2.5 text-sm font-medium shadow-sm">
                            Ingresar
                        </button>
                    </form>
                </div>

                <p class="text-center text-xs text-gray-400 mt-6">
                    ¿Eres administrador? <a href="<?php echo e(route('admin.login')); ?>" class="text-cybertec-acento hover:underline">Ingresa aquí</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/participante/login.blade.php ENDPATH**/ ?>