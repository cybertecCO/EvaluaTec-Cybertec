<?php $__env->startSection('titulo', 'Dashboard'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-cybertec-navy to-[#0F1240] text-white p-6 md:p-8 mb-8">
        <img src="https://images.pexels.com/photos/4344114/pexels-photo-4344114.jpeg?auto=compress&cs=tinysrgb&w=1200"
             alt="Equipo en reunión corporativa"
             class="absolute inset-0 w-full h-full object-cover opacity-20">
        <div class="absolute inset-0 bg-gradient-to-r from-cybertec-navy via-cybertec-navy/80 to-transparent"></div>
        <div class="relative z-10 max-w-xl">
            <h1 class="font-display text-2xl font-bold mb-2">Bienvenido al panel administrativo</h1>
            <p class="text-white/70 text-sm">
                Administra empresas, participantes, capacitaciones y evaluaciones, y entrega diplomas verificables automáticamente.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 <?php echo e($esGeneral ? 'lg:grid-cols-5' : 'lg:grid-cols-4'); ?> gap-4 mb-8">
        <?php if($esGeneral): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 border-t-4 border-t-cybertec-blue">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm text-gray-500">Empresas activas</p>
                    <div class="h-8 w-8 rounded-lg bg-cybertec-blue/10 text-cybertec-blue flex items-center justify-center">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/></svg>
                    </div>
                </div>
                <p class="text-3xl font-display font-bold text-cybertec-navy"><?php echo e($totalEmpresas); ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 border-t-4 border-t-cybertec-navy">
            <div class="flex items-center justify-between mb-2">
                <p class="text-sm text-gray-500">Participantes activos</p>
                <div class="h-8 w-8 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9.5" r="2.3"/><path d="M3 20c0-3.1 2.6-5.3 6-5.3s6 2.2 6 5.3"/></svg>
                </div>
            </div>
            <p class="text-3xl font-display font-bold text-cybertec-navy"><?php echo e($totalParticipantes); ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 border-t-4 border-t-cybertec-amber">
            <div class="flex items-center justify-between mb-2">
                <p class="text-sm text-gray-500">Diplomas emitidos</p>
                <div class="h-8 w-8 rounded-lg bg-cybertec-amber/10 text-cybertec-amber flex items-center justify-center">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5"/><path d="M9 13.5L7 21l5-3 5 3-2-7.5"/></svg>
                </div>
            </div>
            <p class="text-3xl font-display font-bold text-cybertec-navy"><?php echo e($totalDiplomas); ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 border-t-4 border-t-green-500">
            <div class="flex items-center justify-between mb-2">
                <p class="text-sm text-gray-500">Cursos (capacitaciones)</p>
                <div class="h-8 w-8 rounded-lg bg-green-50 text-green-600 flex items-center justify-center">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/></svg>
                </div>
            </div>
            <p class="text-3xl font-display font-bold text-cybertec-navy"><?php echo e($totalCapacitaciones); ?></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 border-t-4 border-t-cybertec-acento">
            <div class="flex items-center justify-between mb-2">
                <p class="text-sm text-gray-500">Áreas</p>
                <div class="h-8 w-8 rounded-lg bg-cybertec-acento/10 text-cybertec-acento flex items-center justify-center">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                </div>
            </div>
            <p class="text-3xl font-display font-bold text-cybertec-navy"><?php echo e($totalAreas); ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-8">
        <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col items-center justify-center text-center">
            <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">Tasa de aprobación</p>
            <?php if($totalResultados > 0): ?>
                <div class="relative h-32 w-32">
                    <div class="absolute inset-0 rounded-full" style="background: conic-gradient(#1B92D0 0% <?php echo e($porcentajeAprobados); ?>%, #e5e7eb <?php echo e($porcentajeAprobados); ?>% 100%);"></div>
                    <div class="absolute inset-2 bg-white rounded-full flex flex-col items-center justify-center">
                        <span class="text-2xl font-display font-bold text-cybertec-navy"><?php echo e($porcentajeAprobados); ?>%</span>
                        <span class="text-[11px] text-gray-400">aprobados</span>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mt-4"><?php echo e($totalAprobados); ?> de <?php echo e($totalResultados); ?> intentos entregados</p>
            <?php else: ?>
                <div class="h-32 w-32 rounded-full border-8 border-gray-100 flex items-center justify-center">
                    <span class="text-xs text-gray-400 px-4">Sin datos aún</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Últimos diplomas emitidos</p>
                <span class="text-xs bg-cybertec-navy/5 text-cybertec-navy px-2 py-1 rounded-full"><?php echo e($totalEvaluaciones); ?> evaluaciones publicadas</span>
            </div>

            <?php $__empty_1 = true; $__currentLoopData = $ultimosDiplomas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $certificado): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="flex items-center justify-between py-2.5 <?php echo e(! $loop->last ? 'border-b border-gray-100' : ''); ?>">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-8 w-8 shrink-0 rounded-full bg-cybertec-amber/10 text-cybertec-amber flex items-center justify-center">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5"/><path d="M9 13.5L7 21l5-3 5 3-2-7.5"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-cybertec-navy truncate"><?php echo e($certificado->intento?->participante?->nombre_completo ?? 'Participante eliminado'); ?></p>
                            <p class="text-xs text-gray-500 truncate"><?php echo e($certificado->intento?->evaluacion?->nombre ?? 'Evaluación eliminada'); ?></p>
                        </div>
                    </div>
                    <span class="text-xs text-gray-400 shrink-0 ml-3"><?php echo e($certificado->generado_at?->diffForHumans()); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-sm text-gray-400 text-center py-6">Aún no se han emitido diplomas.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if($esGeneral): ?>
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Resumen por empresa</h2>
                <span class="text-xs text-gray-400">Cada fila es independiente — nada se mezcla entre empresas</span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">Empresa</th>
                            <th class="px-4 py-3 text-center">Participantes</th>
                            <th class="px-4 py-3 text-center">Áreas</th>
                            <th class="px-4 py-3 text-center">Capacitaciones</th>
                            <th class="px-4 py-3 text-center">Evaluaciones</th>
                            <th class="px-4 py-3 text-center">Diplomas</th>
                            <th class="px-4 py-3 text-center">% Aprobación</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__empty_1 = true; $__currentLoopData = $resumenPorEmpresa; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fila): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td class="px-4 py-3 font-medium text-cybertec-navy">
                                    <a href="<?php echo e(route('admin.empresas.show', $fila['empresa'])); ?>" class="hover:underline">
                                        <?php echo e($fila['empresa']->nombre); ?>

                                    </a>
                                </td>
                                <td class="px-4 py-3 text-center"><?php echo e($fila['participantes']); ?></td>
                                <td class="px-4 py-3 text-center"><?php echo e($fila['areas']); ?></td>
                                <td class="px-4 py-3 text-center"><?php echo e($fila['capacitaciones']); ?></td>
                                <td class="px-4 py-3 text-center"><?php echo e($fila['evaluaciones']); ?></td>
                                <td class="px-4 py-3 text-center"><?php echo e($fila['diplomas']); ?></td>
                                <td class="px-4 py-3 text-center">
                                    <?php echo e($fila['porcentaje_aprobacion'] !== null ? $fila['porcentaje_aprobacion'].'%' : '—'); ?>

                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-gray-400">Sin empresas activas todavía.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Accesos rápidos</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <a href="<?php echo e(route('admin.empresas.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
            <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/></svg>
            </div>
            <p class="font-medium text-cybertec-navy">Empresas</p>
            <p class="text-xs text-gray-500 mt-1">Gestiona las empresas clientes</p>
        </a>

        <a href="<?php echo e(route('admin.participantes.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
            <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9.5" r="2.3"/><path d="M3 20c0-3.1 2.6-5.3 6-5.3s6 2.2 6 5.3"/></svg>
            </div>
            <p class="font-medium text-cybertec-navy">Participantes</p>
            <p class="text-xs text-gray-500 mt-1">Importa y administra participantes</p>
        </a>

        <a href="<?php echo e(route('admin.capacitaciones.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
            <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10.3 9l4.4 3-4.4 3z" fill="currentColor" stroke="none"/></svg>
            </div>
            <p class="font-medium text-cybertec-navy">Capacitaciones</p>
            <p class="text-xs text-gray-500 mt-1">Videos y contenidos de formación</p>
        </a>

        <a href="<?php echo e(route('admin.areas.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
            <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            </div>
            <p class="font-medium text-cybertec-navy">Áreas</p>
            <p class="text-xs text-gray-500 mt-1">Departamentos de cada empresa</p>
        </a>

        <a href="<?php echo e(route('admin.evaluaciones.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
            <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 13l2 2 4-4"/></svg>
            </div>
            <p class="font-medium text-cybertec-navy">Evaluaciones</p>
            <p class="text-xs text-gray-500 mt-1">Crea y publica evaluaciones</p>
        </a>

        <a href="<?php echo e(route('admin.informes.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
            <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V11M12 20V4M20 20v-7"/></svg>
            </div>
            <p class="font-medium text-cybertec-navy">Informes</p>
            <p class="text-xs text-gray-500 mt-1">Resultados e indicadores</p>
        </a>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewAny', \App\Models\PlantillaDiploma::class)): ?>
            <a href="<?php echo e(route('admin.plantillas-diploma.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
                <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5"/><path d="M9 13.5L7 21l5-3 5 3-2-7.5"/></svg>
                </div>
                <p class="font-medium text-cybertec-navy">Plantillas de diploma</p>
                <p class="text-xs text-gray-500 mt-1">Diseño de certificados</p>
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewAny', \App\Models\Administrador::class)): ?>
            <a href="<?php echo e(route('admin.administradores.index')); ?>" class="group bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:border-cybertec-blue hover:shadow-md transition">
                <div class="h-10 w-10 rounded-lg bg-cybertec-navy/10 text-cybertec-navy flex items-center justify-center mb-3 group-hover:bg-cybertec-navy group-hover:text-white transition">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 5-3.5 7.5-7 9-3.5-1.5-7-4-7-9V6z"/><path d="M9.5 12l1.8 1.8L15 10"/></svg>
                </div>
                <p class="font-medium text-cybertec-navy">Usuarios</p>
                <p class="text-xs text-gray-500 mt-1">Administradores y permisos</p>
            </a>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/dashboard.blade.php ENDPATH**/ ?>