<?php $__env->startSection('titulo', 'Importar participantes'); ?>

<?php $__env->startSection('contenido'); ?>
    <h1 class="text-2xl font-semibold text-cybertec-navy mb-2">Importar participantes</h1>
    <p class="text-sm text-gray-500 mb-6">
        Sube un archivo .csv o .xlsx con las columnas: nombre_completo, tipo_documento, numero_documento, email, empresa_nit, cargo, area, dependencia.
        La columna "area" admite varias separadas por "|" (ej. "Logística|Ventas") si el participante pertenece a más de una.
        <a href="<?php echo e(route('admin.participantes.importar.plantilla')); ?>" class="text-cybertec-blue hover:underline">Descargar plantilla</a>.
    </p>

    <form method="POST" action="<?php echo e(route('admin.participantes.importar.previsualizar')); ?>"
          enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 max-w-lg">
        <?php echo csrf_field(); ?>
        <label class="block text-sm font-medium text-gray-700 mb-1">Archivo (.csv o .xlsx, máx. 5MB)</label>
        <input type="file" name="archivo" accept=".csv,.txt,.xlsx,.xls" required
            class="w-full text-sm border border-gray-300 rounded-md p-2">

        <button type="submit" class="mt-4 bg-cybertec-navy hover:bg-cybertec-blue text-white text-sm px-4 py-2 rounded-md">
            Continuar
        </button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/participantes/importar.blade.php ENDPATH**/ ?>