<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('farmacia-dispensar')) ?>" class="btn btn-success"><i class="bi bi-bag-check"></i> Dispensar</a>
</div>

<form method="GET" action="<?= e(url('farmacia-dispensaciones')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por paciente o documento" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-md-3">
        <input type="date" name="fecha" class="form-control" value="<?= e($fecha) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('farmacia-dispensaciones')) ?>" class="btn btn-link">Hoy</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Hora</th><th>Paciente</th><th>Medicamento</th><th>Lote</th><th class="text-end">Cant.</th>
            <th class="text-end">Total</th><th>Tipo</th><th>Dispensado por</th>
        </tr></thead>
        <tbody>
        <?php foreach ($dispensaciones as $d): ?>
            <tr>
                <td><?= e(substr($d['fecha_hora'], 11, 5)) ?></td>
                <td><?= e($d['paciente']) ?><br><small class="text-muted"><?= e($d['numero_documento']) ?></small></td>
                <td>
                    <?= e($d['nombre_comercial'] . ' ' . $d['concentracion']) ?>
                    <?= $d['id_detalle_receta'] ? '<span class="badge bg-info">Receta</span>' : '' ?>
                </td>
                <td><?= e($d['numero_lote']) ?></td>
                <td class="text-end"><?= (int) $d['cantidad'] ?></td>
                <td class="text-end"><?= number_format((float) $d['total'], 2) ?></td>
                <td><?= e(str_replace('_', ' ', $d['tipo'])) ?></td>
                <td><?= e($d['usuario']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$dispensaciones): ?>
            <tr><td colspan="8" class="text-center text-muted">No hay dispensaciones en esa fecha.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
