<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('hospitalizacion-ingreso-crear')) ?>" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Nuevo ingreso</a>
</div>

<?php // Leyenda con totales por estado ?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($estados as $codigo => [$texto, $color, $icono]): ?>
        <span class="badge bg-<?= e($color) ?> fs-6 fw-normal">
            <i class="bi <?= e($icono) ?>"></i> <?= e($texto) ?>: <?= (int) $conteo[$codigo] ?>
        </span>
    <?php endforeach; ?>
</div>

<?php if (!$areas): ?>
    <div class="alert alert-info">
        No hay camas registradas en áreas activas.
        <?= tieneRol(['Administrador']) ? 'Crea áreas, habitaciones y camas en sus pestañas.' : 'Pide al administrador que las registre.' ?>
    </div>
<?php endif; ?>

<?php foreach ($areas as $area): ?>
    <div class="card mb-3"><div class="card-body">
        <h5 class="card-title">
            <?= e($area['nombre']) ?>
            <?= $area['piso'] !== null ? '<small class="text-muted">· Piso ' . (int) $area['piso'] . '</small>' : '' ?>
        </h5>

        <?php foreach ($area['habitaciones'] as $hab): ?>
            <div class="mb-3">
                <div class="small text-muted mb-1">
                    <i class="bi bi-door-closed"></i> Habitación <?= e($hab['numero']) ?> · <?= e(ucfirst(strtolower($hab['tipo']))) ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($hab['camas'] as $c): ?>
                        <?php [$texto, $color, $icono] = $estados[$c['estado']]; ?>
                        <div class="border border-2 border-<?= e($color) ?> rounded p-2 text-center" style="width:170px">
                            <div class="fw-bold"><i class="bi <?= e($icono) ?> text-<?= e($color) ?>"></i> Cama <?= e($c['codigo']) ?></div>
                            <span class="badge bg-<?= e($color) ?>"><?= e($texto) ?></span>

                            <?php if ($c['id_ingreso']): ?>
                                <div class="small mt-1 text-truncate" title="<?= e($c['paciente']) ?>"><?= e($c['paciente']) ?></div>
                                <div class="small text-muted">Desde <?= e(substr($c['fecha_ingreso'], 0, 10)) ?></div>
                                <a href="<?= e(url('hospitalizacion-alta&id=' . ((int) $c['id_ingreso']))) ?>" class="btn btn-sm btn-outline-danger mt-1 w-100">
                                    <i class="bi bi-box-arrow-right"></i> Alta
                                </a>
                            <?php else: ?>
                                <?php if (in_array($c['estado'], $estadosIngreso, true)): ?>
                                    <a href="<?= e(url('hospitalizacion-ingreso-crear&cama=' . ((int) $c['id_cama']))) ?>" class="btn btn-sm btn-outline-primary mt-1 w-100">
                                        <i class="bi bi-box-arrow-in-right"></i> Ingresar
                                    </a>
                                <?php endif; ?>
                                <div class="dropdown mt-1">
                                    <button class="btn btn-sm btn-light border w-100 dropdown-toggle" data-bs-toggle="dropdown">Cambiar estado</button>
                                    <ul class="dropdown-menu">
                                        <?php foreach ($estadosManuales as $em): ?>
                                            <?php if ($em === $c['estado']) continue; ?>
                                            <li><?= botonPost('hospitalizacion-cama-estado', ['id' => (int) $c['id_cama'], 'estado' => $em],
                                                '<span class="badge bg-' . e($estados[$em][1]) . '">&nbsp;</span> ' . e($estados[$em][0]),
                                                ['clase' => 'dropdown-item', 'enLinea' => false]) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div></div>
<?php endforeach; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
