<?php
// Plantilla común de las páginas de error. La usan 403.php, 404.php y 500.php.
// Recibe: $codigo, $tituloError, $icono, $mensaje (puede venir de mostrarError) y $detalle (solo en desarrollo).
// No depende de la sesión ni de la base de datos: debe funcionar aunque todo lo demás falle.
$esc = fn($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
$inicio = (defined('BASE_URL') ? BASE_URL : '') . '/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Sistema de gestión clínica (acceso restringido al personal).">
    <link rel="icon" type="image/svg+xml" href="<?= $esc($inicio . 'favicon.svg') ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title><?= $esc($codigo . ' - ' . $tituloError) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"></noscript>
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm text-center" style="max-width:560px; width:100%">
        <div class="card-body p-5">
            <i class="bi <?= $esc($icono) ?> display-3 text-secondary"></i>
            <h1 class="display-5 fw-bold mt-2"><?= (int) $codigo ?></h1>
            <h2 class="h5 mb-3"><?= $esc($tituloError) ?></h2>
            <p class="text-muted"><?= $esc($mensaje) ?></p>
            <a href="<?= $esc($inicio) ?>" class="btn btn-primary mt-2"><i class="bi bi-house"></i> Ir al inicio</a>
            <button type="button" class="btn btn-outline-secondary mt-2" onclick="history.back()">Volver</button>
        </div>
        <?php if (!empty($detalle)): ?>
            <!-- Solo en APP_ENV=desarrollo -->
            <pre class="text-start small bg-dark text-light p-3 m-0 rounded-bottom" style="white-space:pre-wrap; max-height:300px; overflow:auto"><?= $esc($detalle) ?></pre>
        <?php endif; ?>
    </div>
</body>
</html>
