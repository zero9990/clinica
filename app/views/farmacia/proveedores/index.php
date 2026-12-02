<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('farmacia-proveedor-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>RUC</th><th>Razón social</th><th>Contacto</th><th>Teléfono</th><th>Email</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($proveedores as $p): ?>
            <tr>
                <td><?= e($p['ruc']) ?></td>
                <td><?= e($p['razon_social']) ?></td>
                <td><?= e($p['contacto']) ?></td>
                <td><?= e($p['telefono']) ?></td>
                <td><?= e($p['email']) ?></td>
                <td><span class="badge bg-<?= $p['estado'] ? 'success' : 'secondary' ?>"><?= $p['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('farmacia-proveedor-editar&id=' . ((int) $p['id_proveedor']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('farmacia-proveedor-estado', ['id' => (int) $p['id_proveedor'], 'estado' => $p['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($p['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($p['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este proveedor?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$proveedores): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay proveedores.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
