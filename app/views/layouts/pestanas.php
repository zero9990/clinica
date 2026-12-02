<?php
// Pestañas reutilizables de un módulo.
// Antes de incluirlo define: $pestanas = [ruta => [texto, icono, prefijo de rutas que la marcan activa]]
$rutaPestana = $_GET['ruta'] ?? '';
?>
<ul class="nav nav-tabs mb-3">
    <?php foreach ($pestanas as $ruta => [$texto, $icono, $prefijo]): ?>
        <?php $activa = $rutaPestana === $ruta || str_starts_with($rutaPestana, $prefijo); ?>
        <li class="nav-item">
            <a class="nav-link <?= $activa ? 'active' : '' ?>" href="<?= e(url(($ruta))) ?>">
                <i class="bi <?= e($icono) ?>"></i> <?= e($texto) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
