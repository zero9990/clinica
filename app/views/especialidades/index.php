<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('especialidad-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr><th>Nombre</th><th>Descripción</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($especialidades as $es): ?>
            <tr>
                <td><?= e($es['nombre']) ?></td>
                <td><?= e($es['descripcion']) ?></td>
                <td><span class="badge bg-<?= $es['estado'] ? 'success' : 'secondary' ?>"><?= $es['estado'] ? 'Activa' : 'Inactiva' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('especialidad-editar&id=' . ((int) $es['id_especialidad']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('especialidad-estado', ['id' => (int) $es['id_especialidad'], 'estado' => $es['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($es['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($es['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de esta especialidad?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$especialidades): ?>
            <tr><td colspan="4" class="text-center text-muted">No hay especialidades.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>