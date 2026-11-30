<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; color: #1C1F26;">
    <p>Hola <?php echo e($intento->participante->nombre_completo); ?>,</p>

    <p>
        Presentaste la evaluación <strong><?php echo e($intento->evaluacion->nombre); ?></strong> y obtuviste un
        <?php echo e(rtrim(rtrim(number_format((float) $intento->resultado->porcentaje, 2), '0'), '.')); ?>%,
        por debajo del mínimo requerido para aprobar.
    </p>

    <p>Ingresa a tu panel en EVALUA-TEC para ver si aún tienes intentos disponibles.</p>

    <p style="color: #6b7280; font-size: 12px;">Cybertec SAS — EVALUA-TEC</p>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/emails/resultado-no-aprobado.blade.php ENDPATH**/ ?>