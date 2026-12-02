<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('medico-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<form method="GET" action="<?= e(url('medicos')) ?>" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por DNI, nombre, apellido o CMP" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Buscar</button>
        <a href="<?= e(url('medicos')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>DNI</th><th>Doctor</th><th>CMP</th><th>Especialidad</th><th>Teléfono</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($medicos as $m): ?>
            <tr>
                <td><?= e($m['dni']) ?></td>
                <td><?= e($m['apellido_paterno'] . ' ' . $m['apellido_materno'] . ', ' . $m['nombres']) ?></td>
                <td><?= e($m['cmp']) ?></td>
                <td><?= e($m['especialidad'] ?? '-') ?></td>
                <td><?= e($m['telefono']) ?></td>
                <td><span class="badge bg-<?= $m['estado'] ? 'success' : 'secondary' ?>"><?= $m['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('medico-editar&id=' . ((int) $m['id_medico']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('medico-estado', ['id' => (int) $m['id_medico'], 'estado' => $m['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($m['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($m['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este doctor?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$medicos): ?>
            <tr><td colspan="7" class="text-center text-muted">Sin resultados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>