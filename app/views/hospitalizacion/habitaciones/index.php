<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('hospitalizacion-habitacion-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva</a>
</div>

<form method="GET" action="<?= e(url('hospitalizacion-habitaciones')) ?>" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="area" class="form-select">
            <option value="0">Todas las áreas</option>
            <?php foreach ($areas as $a): ?>
                <option value="<?= (int) $a['id_area'] ?>" <?= $idArea === (int) $a['id_area'] ? 'selected' : '' ?>><?= e($a['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('hospitalizacion-habitaciones')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Área</th><th>Número</th><th>Tipo</th><th class="text-end">Camas / capacidad</th><th class="text-end">Tarifa/día</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($habitaciones as $h): ?>
            <tr>
                <td><?= e($h['area']) ?></td>
                <td><?= e($h['numero']) ?></td>
                <td><?= e(ucfirst(strtolower($h['tipo']))) ?></td>
                <td class="text-end">
                    <a href="<?= e(url('hospitalizacion-camas&habitacion=' . ((int) $h['id_habitacion']))) ?>"><?= (int) $h['camas'] ?></a> / <?= (int) $h['capacidad'] ?>
                </td>
                <td class="text-end"><?= number_format((float) $h['tarifa_dia'], 2) ?></td>
                <td><span class="badge bg-<?= $h['estado'] ? 'success' : 'secondary' ?>"><?= $h['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('hospitalizacion-habitacion-editar&id=' . ((int) $h['id_habitacion']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('hospitalizacion-habitacion-estado', ['id' => (int) $h['id_habitacion'], 'estado' => $h['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($h['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($h['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de esta habitación?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$habitaciones): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay habitaciones.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
