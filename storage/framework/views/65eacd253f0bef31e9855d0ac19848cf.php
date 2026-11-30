<?php $__env->startSection('titulo', 'Editar capacitación'); ?>

<?php $__env->startSection('contenido'); ?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold text-cybertec-navy"><?php echo e($capacitacion->nombre); ?></h1>
        <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
            'px-3 py-1 rounded-full text-xs font-medium',
            'bg-gray-100 text-gray-600' => $capacitacion->estado === 'borrador',
            'bg-green-100 text-green-700' => $capacitacion->estado === 'publicada',
            'bg-yellow-100 text-yellow-700' => $capacitacion->estado === 'pausada',
            'bg-red-100 text-red-700' => in_array($capacitacion->estado, ['cerrada', 'archivada']),
        ]); ?>">
            <?php echo e(ucfirst($capacitacion->estado)); ?>

        </span>
    </div>

    <?php if($puedeEditar): ?>
        <div class="flex flex-wrap gap-2 mb-6">
            <?php $__currentLoopData = \App\Models\Capacitacion::ESTADOS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $estado): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($estado !== $capacitacion->estado): ?>
                    <form method="POST" action="<?php echo e(route('admin.capacitaciones.estado', $capacitacion)); ?>">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>
                        <input type="hidden" name="estado" value="<?php echo e($estado); ?>">
                        <button type="submit" class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'text-xs font-medium border rounded-full px-3 py-1.5 transition-colors',
                            'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200' => $estado === 'borrador',
                            'bg-green-100 text-green-700 border-green-300 hover:bg-green-200' => $estado === 'publicada',
                            'bg-yellow-100 text-yellow-700 border-yellow-300 hover:bg-yellow-200' => $estado === 'pausada',
                            'bg-orange-100 text-orange-700 border-orange-300 hover:bg-orange-200' => $estado === 'cerrada',
                            'bg-red-100 text-red-700 border-red-300 hover:bg-red-200' => $estado === 'archivada',
                        ]); ?>">
                            Marcar como <?php echo e($estado); ?>

                        </button>
                    </form>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(route('admin.capacitaciones.update', $capacitacion)); ?>" enctype="multipart/form-data"
          class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <?php echo $__env->make('admin.capacitaciones._form', ['capacitacion' => $capacitacion, 'empresas' => $empresas, 'areas' => $areas], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </form>

    <?php if($puedeEditar): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Videos (<?php echo e($capacitacion->videos->count()); ?>)</h2>

            <div class="space-y-2 mb-6">
                <?php $__empty_1 = true; $__currentLoopData = $capacitacion->videos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $video): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3">
                        <div>
                            <p class="text-sm font-medium"><?php echo e($video->titulo); ?></p>
                            <p class="text-xs text-gray-500">
                                <?php echo e($video->youtube_video_id); ?> ·
                                <?php echo e($video->obligatorio ? 'Obligatorio' : 'Opcional'); ?> ·
                                mínimo <?php echo e($video->porcentaje_minimo_reproduccion); ?>%
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <form method="POST" action="<?php echo e(route('admin.capacitaciones.videos.orden', [$capacitacion, $video])); ?>">
                                <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                <input type="hidden" name="direccion" value="subir">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↑</button>
                            </form>
                            <form method="POST" action="<?php echo e(route('admin.capacitaciones.videos.orden', [$capacitacion, $video])); ?>">
                                <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                <input type="hidden" name="direccion" value="bajar">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↓</button>
                            </form>
                            <form method="POST" action="<?php echo e(route('admin.capacitaciones.videos.destroy', [$capacitacion, $video])); ?>"
                                  onsubmit="return confirm('¿Quitar este video de la capacitación?')">
                                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="text-red-600 hover:underline">Quitar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-sm text-gray-400">Sin videos agregados todavía.</p>
                <?php endif; ?>
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Agregar video de YouTube</h3>
            <form method="POST" action="<?php echo e(route('admin.capacitaciones.videos.store', $capacitacion)); ?>" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php echo csrf_field(); ?>
                <input type="text" name="titulo" placeholder="Título" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..." required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="number" name="porcentaje_minimo_reproduccion" min="1" max="100" value="80" required
                    placeholder="% mínimo de reproducción"
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="obligatorio" value="1" checked class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Agregar video
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Materiales (<?php echo e($capacitacion->materiales->count()); ?>)</h2>
            <p class="text-xs text-gray-500 mb-4">Documentos, diapositivas y fotografías descargables para el participante.</p>

            <div class="space-y-2 mb-6">
                <?php $__empty_1 = true; $__currentLoopData = $capacitacion->materiales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $material): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="flex items-center justify-between border border-gray-100 rounded-md px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">
                                <?php switch($material->tipo):
                                    case ('documento'): ?> 📄 <?php break; ?>
                                    <?php case ('diapositiva'): ?> 📊 <?php break; ?>
                                    <?php case ('foto'): ?> 🖼️ <?php break; ?>
                                <?php endswitch; ?>
                                <?php echo e($material->titulo); ?>

                            </p>
                            <p class="text-xs text-gray-500">
                                <?php echo e($material->nombre_original); ?> · <?php echo e($material->tamanoLegible()); ?> ·
                                <?php echo e($material->obligatorio ? 'Obligatorio' : 'Opcional'); ?>

                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <form method="POST" action="<?php echo e(route('admin.capacitaciones.materiales.orden', [$capacitacion, $material])); ?>">
                                <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                <input type="hidden" name="direccion" value="subir">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↑</button>
                            </form>
                            <form method="POST" action="<?php echo e(route('admin.capacitaciones.materiales.orden', [$capacitacion, $material])); ?>">
                                <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                <input type="hidden" name="direccion" value="bajar">
                                <button type="submit" class="text-gray-500 hover:text-cybertec-blue">↓</button>
                            </form>
                            <form method="POST" action="<?php echo e(route('admin.capacitaciones.materiales.destroy', [$capacitacion, $material])); ?>"
                                  onsubmit="return confirm('¿Quitar este material de la capacitación?')">
                                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="text-red-600 hover:underline">Quitar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-sm text-gray-400">Sin materiales agregados todavía.</p>
                <?php endif; ?>
            </div>

            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Subir documento, diapositiva o fotografía</h3>
            <form method="POST" action="<?php echo e(route('admin.capacitaciones.materiales.store', $capacitacion)); ?>"
                  enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php echo csrf_field(); ?>
                <input type="text" name="titulo" placeholder="Título" required
                    class="rounded-md border-gray-300 text-sm focus:border-cybertec-blue focus:ring-cybertec-blue">
                <input type="file" name="archivo" required
                    accept=".pdf,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.bmp"
                    class="text-sm border border-gray-300 rounded-md p-1.5">
                <label class="flex items-center gap-2 text-sm text-gray-600 sm:col-span-2">
                    <input type="checkbox" name="obligatorio" value="1" class="rounded border-gray-300">
                    Obligatorio
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                        Subir material
                    </button>
                </div>
            </form>
            <p class="text-xs text-gray-400 mt-2">
                Formatos admitidos: PDF, PowerPoint e imágenes (JPG, PNG, GIF, BMP). Máximo 20 MB. Los documentos deben subirse en PDF para poder verse en línea.
            </p>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/capacitaciones/edit.blade.php ENDPATH**/ ?>