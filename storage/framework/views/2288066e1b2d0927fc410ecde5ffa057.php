<?php $__env->startSection('titulo', 'Importar preguntas'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-2">Importar preguntas — <?php echo e($banco->nombre); ?></h1>
    <p class="text-sm text-gray-500 mb-2">
        Sube un archivo .csv o .xlsx con las columnas: tipo, enunciado, valor, explicacion, categoria, dificultad,
        opcion_1, opcion_1_correcta, opcion_2, opcion_2_correcta... (agrega más pares opcion_N si una pregunta
        necesita más opciones). En cada opcion_N_correcta escribe "si" para marcarla como correcta.
    </p>
    <p class="text-sm text-gray-500 mb-6">
        Plantillas de ejemplo:
        <a href="<?php echo e(route('admin.bancos-preguntas.preguntas.importar.plantilla', [$banco, 'tipo' => 'opcion-multiple'])); ?>" class="text-cybertec-blue hover:underline">opción múltiple</a>
        ·
        <a href="<?php echo e(route('admin.bancos-preguntas.preguntas.importar.plantilla', [$banco, 'tipo' => 'verdadero-falso'])); ?>" class="text-cybertec-blue hover:underline">verdadero / falso</a>
    </p>

    <form method="POST" action="<?php echo e(route('admin.bancos-preguntas.preguntas.importar.previsualizar', $banco)); ?>"
          enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 max-w-lg">
        <?php echo csrf_field(); ?>
        <label class="block text-sm font-medium text-gray-700 mb-1">Archivo (.csv o .xlsx, máx. 5MB)</label>
        <input type="file" name="archivo" accept=".csv,.txt,.xlsx,.xls" required
            class="w-full text-sm border border-gray-300 rounded-md p-2">

        <div class="mt-4 flex items-center gap-3">
            <button type="submit" class="bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
                Continuar
            </button>
            <a href="<?php echo e(route('admin.bancos-preguntas.edit', $banco)); ?>" class="text-sm text-gray-500">Cancelar</a>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/bancos-preguntas/importar_preguntas.blade.php ENDPATH**/ ?>