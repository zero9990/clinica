<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('facturacion-metodo-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Nombre</th><th>Pide referencia</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($metodos as $m): ?>
            <tr>
                <td><?= e($m['nombre']) ?></td>
                <td><?= $m['requiere_referencia'] ? 'Sí' : 'No' ?></td>
                <td><span class="badge bg-<?= $m['estado'] ? 'success' : 'secondary' ?>"><?= $m['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('facturacion-metodo-editar&id=' . ((int) $m['id_metodo_pago']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('facturacion-metodo-estado', ['id' => (int) $m['id_metodo_pago'], 'estado' => $m['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($m['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($m['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este método de pago?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$metodos): ?>
            <tr><td colspan="4" class="text-center text-muted">No hay métodos de pago.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
