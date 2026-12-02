<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('hospitalizacion-area-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Nombre</th><th>Piso</th><th>Descripción</th><th class="text-end">Habitaciones</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($areas as $a): ?>
            <tr>
                <td><?= e($a['nombre']) ?></td>
                <td><?= e($a['piso'] ?? '-') ?></td>
                <td><?= e($a['descripcion']) ?></td>
                <td class="text-end">
                    <a href="<?= e(url('hospitalizacion-habitaciones&area=' . ((int) $a['id_area']))) ?>"><?= (int) $a['habitaciones'] ?></a>
                </td>
                <td><span class="badge bg-<?= $a['estado'] ? 'success' : 'secondary' ?>"><?= $a['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('hospitalizacion-area-editar&id=' . ((int) $a['id_area']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('hospitalizacion-area-estado', ['id' => (int) $a['id_area'], 'estado' => $a['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($a['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($a['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de esta área? Si se desactiva, sus camas no aparecen en el mapa.']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$areas): ?>
            <tr><td colspan="6" class="text-center text-muted">No hay áreas.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
