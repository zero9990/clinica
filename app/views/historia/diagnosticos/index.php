<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <?php if (!$soloLectura): ?>
        <a href="<?= e(url('historia-diagnostico-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
    <?php endif; ?>
</div>

<form method="GET" action="<?= e(url('historia-diagnosticos')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por código o descripción" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Buscar</button>
        <a href="<?= e(url('historia-diagnosticos')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Código</th><th>Descripción</th><th>Capítulo</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($diagnosticos as $d): ?>
            <tr>
                <td><strong><?= e($d['codigo_cie10']) ?></strong></td>
                <td><?= e($d['descripcion']) ?></td>
                <td><?= e($d['capitulo']) ?></td>
                <td><span class="badge bg-<?= $d['estado'] ? 'success' : 'secondary' ?>"><?= $d['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <?php if (!$soloLectura): ?>
                        <a href="<?= e(url('historia-diagnostico-editar&id=' . ((int) $d['id_diagnostico']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <?= botonPost('historia-diagnostico-estado', ['id' => (int) $d['id_diagnostico'], 'estado' => $d['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($d['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($d['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este diagnóstico?']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$diagnosticos): ?>
            <tr><td colspan="5" class="text-center text-muted">No hay diagnósticos.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
