<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('seguro-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Nombre</th><th>Tipo</th><th>RUC</th><th>Cobertura</th><th>Teléfono</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($seguros as $s): ?>
            <tr>
                <td><?= e($s['nombre']) ?></td>
                <td><?= e($s['tipo']) ?></td>
                <td><?= e($s['ruc']) ?></td>
                <td><?= e($s['cobertura_porcentaje']) ?>%</td>
                <td><?= e($s['telefono']) ?></td>
                <td><span class="badge bg-<?= $s['estado'] ? 'success' : 'secondary' ?>"><?= $s['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('seguro-editar&id=' . ((int) $s['id_seguro']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('seguro-estado', ['id' => (int) $s['id_seguro'], 'estado' => $s['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($s['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($s['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este seguro?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$seguros): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay seguros.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>