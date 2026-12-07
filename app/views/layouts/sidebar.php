<?php
global $modulos;
$rutaActual = explode('-', $_GET['ruta'] ?? '')[0];
$soloAdmin = ['usuarios', 'configuracion', 'auditoria'];
?>
<aside class="sidebar offcanvas-md offcanvas-start" id="menuLateral" tabindex="-1" aria-labelledby="menuLateralTitulo">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title h5" id="menuLateralTitulo">Menú</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#menuLateral" aria-label="Cerrar menú"></button>
    </div>
    <div class="offcanvas-body">
        <nav aria-label="Menú principal" class="w-100">
            <?php foreach ($modulos as $m): ?>
                <?php
                // Salta módulos desactivados y los exclusivos del administrador
                if (!$m['estado']) continue;
                if (in_array($m['codigo'], $soloAdmin, true) && !tieneRol(['Administrador'])) continue;
                $activo = str_starts_with($m['ruta'], $rutaActual);
                ?>
                <a href="<?= e(url(($m['ruta']))) ?>" class="<?= $activo ? 'activo' : '' ?>">
                    <i class="bi <?= e($m['icono']) ?>"></i> <?= e($m['nombre']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</aside>
<main class="contenido">
    <?php if (!empty($_SESSION['mensaje'])): ?>
        <?php if (($_SESSION['tipo_mensaje'] ?? '') === 'error'): ?>
            <!-- Error: queda visible hasta que el usuario lo cierre -->
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?= e($_SESSION['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php else: ?>
            <!-- Éxito: se oculta solo (dashboard.js) y también se puede cerrar -->
            <div class="alert alert-success alert-dismissible fade show alert-auto" role="alert">
                <i class="bi bi-check-circle"></i> <?= e($_SESSION['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
    <?php endif; ?>