<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('hospitalizacion-ingreso-crear')) ?>" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Nuevo ingreso</a>
</div>

<form method="GET" action="<?= e(url('hospitalizacion-ingresos')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por paciente o documento" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-md-3">
        <select name="estado" class="form-select">
            <option value="INTERNADO" <?= $estado === 'INTERNADO' ? 'selected' : '' ?>>Internados</option>
            <option value="ALTA" <?= $estado === 'ALTA' ? 'selected' : '' ?>>Dados de alta</option>
            <option value="" <?= $estado === '' ? 'selected' : '' ?>>Todos</option>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('hospitalizacion-ingresos')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Paciente</th><th>Ubicación</th><th>Médico</th><th>Ingreso</th><th class="text-end">Días</th>
            <th>Diagnóstico / motivo</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($ingresos as $i): ?>
            <tr>
                <td><?= e($i['paciente']) ?><br><small class="text-muted"><?= e($i['numero_documento']) ?></small></td>
                <td><?= e($i['ubicacion']) ?></td>
                <td><?= e($i['medico']) ?></td>
                <td>
                    <?= e(substr($i['fecha_ingreso'], 0, 16)) ?>
                    <?= $i['fecha_alta'] ? '<br><small class="text-muted">Alta: ' . e(substr($i['fecha_alta'], 0, 16)) . '</small>' : '' ?>
                </td>
                <td class="text-end"><?= (int) $i['dias'] ?></td>
                <td>
                    <?= $i['codigo_cie10'] ? '<strong>' . e($i['codigo_cie10']) . '</strong> ' . e($i['diagnostico']) . '<br>' : '' ?>
                    <small class="text-muted"><?= e($i['motivo_ingreso']) ?></small>
                </td>
                <td>
                    <span class="badge bg-<?= $i['estado'] === 'INTERNADO' ? 'danger' : 'success' ?>"><?= e($i['estado']) ?></span>
                    <?= $i['tipo_alta'] ? '<br><small>' . e($i['tipo_alta']) . '</small>' : '' ?>
                </td>
                <td class="text-end">
                    <?php if ($i['estado'] === 'INTERNADO'): ?>
                        <a href="<?= e(url('hospitalizacion-alta&id=' . ((int) $i['id_ingreso']))) ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-box-arrow-right"></i> Alta
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$ingresos): ?>
            <tr><td colspan="8" class="text-center text-muted">No hay registros.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
