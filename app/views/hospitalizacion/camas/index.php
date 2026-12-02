<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('hospitalizacion-cama-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva</a>
</div>

<form method="GET" action="<?= e(url('hospitalizacion-camas')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <select name="habitacion" class="form-select">
            <option value="0">Todas las habitaciones</option>
            <?php foreach ($habitaciones as $h): ?>
                <option value="<?= (int) $h['id_habitacion'] ?>" <?= $idHabitacion === (int) $h['id_habitacion'] ? 'selected' : '' ?>>
                    <?= e($h['area'] . ' · Hab. ' . $h['numero']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('hospitalizacion-camas')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Área</th><th>Habitación</th><th>Cama</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($camas as $c): ?>
            <?php [$texto, $color] = $estados[$c['estado']]; ?>
            <tr>
                <td><?= e($c['area']) ?></td>
                <td><?= e($c['habitacion']) ?></td>
                <td><?= e($c['codigo']) ?></td>
                <td><span class="badge bg-<?= e($color) ?>"><?= e($texto) ?></span></td>
                <td class="text-end">
                    <?php if ($c['estado'] !== 'OCUPADA'): ?>
                        <a href="<?= e(url('hospitalizacion-cama-editar&id=' . ((int) $c['id_cama']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <?= botonPost('hospitalizacion-cama-eliminar', ['id' => (int) $c['id_cama']], '<i class="bi bi-trash"></i>',
                            ['clase' => 'btn btn-sm btn-outline-danger', 'confirmar' => '¿Eliminar esta cama? Solo es posible si nunca tuvo ingresos.']) ?>
                    <?php else: ?>
                        <small class="text-muted">Ocupada</small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$camas): ?>
            <tr><td colspan="5" class="text-center text-muted">No hay camas.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
