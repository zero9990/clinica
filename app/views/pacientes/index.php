<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('paciente-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<form method="GET" action="<?= e(url('pacientes')) ?>" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por documento, nombre o apellido" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Buscar</button>
        <a href="<?= e(url('pacientes')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Documento</th><th>Paciente</th><th>Teléfono</th><th>Email</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pacientes as $p): ?>
            <tr>
                <td><?= e($p['tipo_documento'] . ' ' . $p['numero_documento']) ?></td>
                <td><?= e($p['apellido_paterno'] . ' ' . $p['apellido_materno'] . ', ' . $p['nombres']) ?></td>
                <td><?= e($p['telefono']) ?></td>
                <td><?= e($p['email']) ?></td>
                <td><span class="badge bg-<?= $p['estado'] ? 'success' : 'secondary' ?>"><?= $p['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <?php $nombre = $p['apellido_paterno'] . ' ' . $p['nombres']; ?>
                    <a href="<?= e(url('paciente-ficha&id=' . ((int) $p['id_paciente']))) ?>" class="btn btn-sm btn-outline-info" title="Ver ficha" aria-label="Ver ficha de <?= e($nombre) ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                    <a href="<?= e(url('paciente-editar&id=' . ((int) $p['id_paciente']))) ?>" class="btn btn-sm btn-outline-primary" title="Editar" aria-label="Editar paciente <?= e($nombre) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    <?= botonPost('paciente-estado', ['id' => (int) $p['id_paciente'], 'estado' => $p['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($p['estado'] ? 'x-circle' : 'check-circle') . '" aria-hidden="true"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($p['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este paciente?', 'titulo' => $p['estado'] ? 'Desactivar paciente' : 'Activar paciente']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pacientes): ?>
            <tr><td colspan="6" class="text-center text-muted">Sin resultados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>