<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('farmacia-categoria-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Nombre</th><th>Descripción</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($categorias as $c): ?>
            <tr>
                <td><?= e($c['nombre']) ?></td>
                <td><?= e($c['descripcion']) ?></td>
                <td><span class="badge bg-<?= $c['estado'] ? 'success' : 'secondary' ?>"><?= $c['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('farmacia-categoria-editar&id=' . ((int) $c['id_categoria']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('farmacia-categoria-estado', ['id' => (int) $c['id_categoria'], 'estado' => $c['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($c['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($c['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de esta categoría?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$categorias): ?>
            <tr><td colspan="4" class="text-center text-muted">No hay categorías.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
