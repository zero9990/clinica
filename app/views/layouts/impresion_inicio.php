<?php
// Inicio de una página imprimible (sin menú). Antes de incluir, define:
//   $titulo        título de la pestaña
//   $botones       HTML extra para la barra (opcional), ej. enlaces "Volver"
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f2f2f2; }
        .hoja { max-width: 800px; margin: 20px auto; background: #fff; padding: 32px; position: relative; }
        .caja-numero { border: 2px solid #333; text-align: center; padding: 8px; }
        .sello { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-20deg);
                 font-size: 80px; color: rgba(220, 53, 69, .25); font-weight: bold; pointer-events: none; }
        @media print {
            body { background: #fff; }
            .no-imprimir { display: none !important; }
            .hoja { margin: 0; padding: 0; max-width: none; box-shadow: none !important; }
        }
    </style>
</head>
<body>
<div class="text-center my-3 no-imprimir">
    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-<?= ($_SESSION['tipo_mensaje'] ?? '') === 'error' ? 'danger' : 'success' ?> d-inline-block py-1"><?= e($_SESSION['mensaje']) ?></div><br>
        <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
    <?php endif; ?>
    <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
    <?= $botones ?? '' ?>
</div>
<div class="hoja shadow-sm">
