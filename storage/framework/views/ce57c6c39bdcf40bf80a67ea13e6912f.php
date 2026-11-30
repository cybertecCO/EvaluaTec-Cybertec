<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; color: #1C1F26;">
    <p>Hola <?php echo e($intento->participante->nombre_completo); ?>,</p>

    <p>
        ¡Felicitaciones! Aprobaste la evaluación <strong><?php echo e($intento->evaluacion->nombre); ?></strong>
        con un <?php echo e(rtrim(rtrim(number_format((float) $intento->resultado->porcentaje, 2), '0'), '.')); ?>%.
    </p>

    <p>Adjunto encontrarás tu diploma en PDF. También puedes verificar su autenticidad en cualquier momento con este enlace:</p>

    <p>
        <a href="<?php echo e(route('diplomas.verificar', $certificado->token_publico)); ?>" style="color: #1B92D0;">
            <?php echo e(route('diplomas.verificar', $certificado->token_publico)); ?>

        </a>
    </p>

    <p style="color: #6b7280; font-size: 12px;">
        Código de verificación: <?php echo e($certificado->codigo_unico); ?> — también puedes escribir este código en
        <?php echo e(route('diplomas.verificar.buscar')); ?> para verificar el diploma sin necesidad del enlace.<br>
        Cybertec SAS — EVALUA-TEC
    </p>
</body>
</html>
<?php /**PATH /var/www/vhosts/cybertec.com.co/evaluatec.cybertec.com.co/resources/views/emails/diploma.blade.php ENDPATH**/ ?>