<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
</div>

<form method="GET" action="<?= e(url('historia-pacientes')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por documento, nombre o N° de historia" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Buscar</button>
        <a href="<?= e(url('historia-pacientes')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>N° historia</th><th>Documento</th><th>Paciente</th><th>Apertura</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pacientes as $p): ?>
            <tr>
                <td><?= $p['numero_historia'] ? e($p['numero_historia']) : '<span class="text-muted">Sin historia</span>' ?></td>
                <td><?= e($p['numero_documento']) ?></td>
                <td><?= e($p['paciente']) ?></td>
                <td><?= e($p['fecha_apertura'] ?? '-') ?></td>
                <td class="text-end">
                    <a href="<?= e(url('historia-ver&paciente=' . ((int) $p['id_paciente']))) ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-folder2-open"></i> Ver
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pacientes): ?>
            <tr><td colspan="5" class="text-center text-muted">No se encontraron pacientes.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
