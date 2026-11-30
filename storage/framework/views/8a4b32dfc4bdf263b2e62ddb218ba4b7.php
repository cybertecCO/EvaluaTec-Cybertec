<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; color: #1C1F26; font-size: 11px; }
    h1 { color: #181D5E; font-size: 18px; margin-bottom: 4px; }
    .subtitulo { color: #6b7280; font-size: 11px; margin-bottom: 16px; }
    .indicadores { width: 100%; margin-bottom: 16px; }
    .indicadores td { padding: 8px; text-align: center; border: 1px solid #e5e7eb; }
    .indicadores .valor { font-size: 16px; font-weight: bold; color: #181D5E; }
    table.detalle { width: 100%; border-collapse: collapse; }
    table.detalle th, table.detalle td { border: 1px solid #e5e7eb; padding: 4px 6px; text-align: left; }
    table.detalle th { background: #f9fafb; }
    .aprobado { color: #15803d; font-weight: bold; }
    .no-aprobado { color: #b91c1c; font-weight: bold; }
    .filtros { font-size: 10px; color: #6b7280; margin-bottom: 12px; }
</style>
</head>
<body>
    <h1>Informe de resultados — EVALUA-TEC</h1>
    <p class="subtitulo">Generado el <?php echo e(now()->format('d/m/Y H:i')); ?> — Cybertec SAS</p>

    <?php if(! empty($filtros)): ?>
        <p class="filtros">
            Filtros: <?php echo e(collect($filtros)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ')); ?>

        </p>
    <?php endif; ?>

    <table class="indicadores">
        <tr>
            <td><div class="valor"><?php echo e($indicadores['total']); ?></div>Intentos entregados</td>
            <td><div class="valor"><?php echo e($indicadores['aprobados']); ?></div>Aprobados</td>
            <td><div class="valor"><?php echo e($indicadores['no_aprobados']); ?></div>No aprobados</td>
            <td><div class="valor"><?php echo e($indicadores['porcentaje_promedio']); ?>%</div>Puntaje promedio</td>
            <td><div class="valor"><?php echo e($indicadores['participantes_unicos']); ?></div>Participantes únicos</td>
        </tr>
    </table>

    <?php if($limitado): ?>
        <p class="filtros">Este resumen muestra las primeras 500 filas. Descarga el Excel o CSV para el detalle completo.</p>
    <?php endif; ?>

    <table class="detalle">
        <thead>
            <tr>
                <th>Participante</th>
                <th>Empresa</th>
                <th>Evaluación</th>
                <th>Intento</th>
                <th>%</th>
                <th>Estado</th>
                <th>Entregado</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $resultados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $resultado): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($intento = $resultado->intento); ?>
                <tr>
                    <td><?php echo e($intento->participante->nombre_completo); ?></td>
                    <td><?php echo e($intento->empresaEnMomento->nombre); ?></td>
                    <td><?php echo e($intento->evaluacion->nombre); ?></td>
                    <td>#<?php echo e($intento->numero_intento); ?></td>
                    <td><?php echo e(rtrim(rtrim(number_format((float) $resultado->porcentaje, 2), '0'), '.')); ?>%</td>
                    <td class="<?php echo e($resultado->aprobado ? 'aprobado' : 'no-aprobado'); ?>">
                        <?php echo e($resultado->aprobado ? 'Aprobado' : 'No aprobado'); ?>

                    </td>
                    <td><?php echo e(optional($intento->entregado_at)->format('d/m/Y H:i')); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/admin/informes/pdf.blade.php ENDPATH**/ ?>