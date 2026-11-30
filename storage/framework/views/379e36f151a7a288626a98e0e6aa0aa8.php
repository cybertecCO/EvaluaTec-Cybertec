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
        
        <div class="relative hidden lg:flex flex-col justify-between bg-gradient-to-br from-cybertec-navy to-[#0F1240] text-white p-10 overflow-hidden">
            <img src="https://images.pexels.com/photos/7693218/pexels-photo-7693218.jpeg?auto=compress&cs=tinysrgb&w=1400"
                 alt="Profesionales revisando resultados en un panel digital"
                 class="absolute inset-0 w-full h-full object-cover opacity-25">
            <div class="absolute inset-0 bg-gradient-to-t from-cybertec-navy via-cybertec-navy/80 to-cybertec-navy/40"></div>

            <div class="relative z-10">
                <div class="text-white">
                    <?php echo $__env->make('partials.logo', ['clase' => 'h-11'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>

            <div class="relative z-10 max-w-md">
                <h2 class="font-display text-3xl font-bold leading-tight mb-3">
                    Capacitación, evaluación y <span class="text-cybertec-amber">diplomas automáticos</span>
                </h2>
                <p class="text-white/70 text-sm leading-relaxed">
                    Gestiona empresas, participantes, evaluaciones y certificados verificables desde un solo panel administrativo.
                </p>
            </div>

            <div class="relative z-10">
                <?php echo $__env->make('partials.cybertec-badge', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>

        
        <div class="flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm">
                <div class="text-center mb-8 lg:hidden text-cybertec-navy">
                    <?php echo $__env->make('partials.logo', ['clase' => 'h-10 mx-auto'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>

                <div class="bg-white rounded-2xl shadow-xl shadow-cybertec-navy/10 border border-gray-100 p-8">
                    <h1 class="text-xl font-display font-semibold text-cybertec-navy mb-1">Bienvenido de nuevo</h1>
                    <p class="text-sm text-gray-500 mb-6">Ingresa a tu panel administrativo — Cybertec SAS</p>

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

                    <form method="POST" action="<?php echo e(route('admin.login.intento')); ?>" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="email">Correo</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>
                                    </svg>
                                </span>
                                <input id="email" name="email" type="email" required autofocus value="<?php echo e(old('email')); ?>"
                                    class="w-full pl-10 focus:border-cybertec-blue" placeholder="tucorreo@empresa.com">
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
                                    class="w-full pl-10 pr-10 focus:border-cybertec-blue" placeholder="••••••••">
                                <button type="button" onclick="const p=document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-cybertec-blue">
                                    <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="recordar" class="rounded border-gray-300">
                                Recordarme
                            </label>
                        </div>
                        <button type="submit"
                            class="w-full bg-cybertec-navy hover:bg-cybertec-blue transition text-white rounded-lg py-2.5 text-sm font-medium shadow-sm">
                            Ingresar
                        </button>
                    </form>
                </div>

                <p class="text-center text-xs text-gray-400 mt-6">
                    ¿Eres participante? <a href="<?php echo e(route('inicio')); ?>" class="text-cybertec-blue hover:underline">Ingresa aquí</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/auth/login.blade.php ENDPATH**/ ?>