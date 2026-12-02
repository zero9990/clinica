<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('usuario-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<form method="GET" action="<?= e(url('usuarios')) ?>" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por nombre, apellido o usuario" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Buscar</button>
        <a href="<?= e(url('usuarios')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Usuario</th><th>Nombre</th><th>Rol</th><th>Email</th><th>Último acceso</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= e($u['usuario']) ?></td>
                <td><?= e($u['nombres'] . ' ' . $u['apellidos']) ?></td>
                <td><?= e($u['rol']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['ultimo_acceso'] ?? '-') ?></td>
                <td>
                    <span class="badge bg-<?= $u['activo'] ? 'success' : 'secondary' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span>
                    <?php if (!empty($u['bloqueado'])): ?>
                        <span class="badge bg-danger" title="Bloqueado por intentos fallidos. Edita y guarda el usuario para desbloquearlo.">Bloqueado</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <a href="<?= e(url('usuario-editar&id=' . ((int) $u['id_usuario']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('usuario-estado', ['id' => (int) $u['id_usuario'], 'estado' => $u['activo'] ? 0 : 1],
                        '<i class="bi bi-' . ($u['activo'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($u['activo'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este usuario?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$usuarios): ?>
            <tr><td colspan="7" class="text-center text-muted">Sin resultados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>