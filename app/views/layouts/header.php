<?php
global $clinica;
$nombreClinica = $clinica['nombre_clinica'] ?? 'Clínica';
$colorPrimario = $clinica['color_primario'] ?? '#0d6efd';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Sistema de gestión clínica (acceso restringido al personal).">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title><?= e($titulo ?? 'Inicio') ?> | <?= e($nombreClinica) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"></noscript>
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset('css/dashboard.css')) ?>" rel="stylesheet">
    <style>:root { --color-primario: <?= e($colorPrimario) ?>; }</style>
</head>
<body>
<header class="topbar">
    <div class="marca">
        <button class="btn btn-light btn-sm d-md-none me-2" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#menuLateral" aria-controls="menuLateral" aria-label="Abrir menú">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <?php if (!empty($clinica['logo'])): ?>
            <img src="<?= e(asset('images/logos/' . $clinica['logo'])) ?>" alt="Logo">
        <?php endif; ?>
        <span><?= e($nombreClinica) ?></span>
    </div>
    <div class="usuario-info">
        <span><?= e($_SESSION['usuario']['nombres'] . ' ' . $_SESSION['usuario']['apellidos']) ?>
            <small>(<?= e($_SESSION['usuario']['rol']) ?>)</small></span>
        <a href="<?= e(url('perfil')) ?>" class="btn btn-sm btn-light ms-2">
            <i class="bi bi-person-circle"></i> Mi perfil
        </a>
        <a href="<?= e(url('logout')) ?>" class="btn btn-sm btn-light ms-2">
            <i class="bi bi-box-arrow-right"></i> Salir
        </a>
    </div>
</header>
<div class="layout">