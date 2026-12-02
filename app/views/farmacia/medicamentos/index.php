<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Medicamentos</h4>
    <div>
        <a href="<?= e(url('farmacia-dispensar')) ?>" class="btn btn-success"><i class="bi bi-bag-check"></i> Dispensar</a>
        <a href="<?= e(url('farmacia-medicamento-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
    </div>
</div>

<?php // ----- Alertas ----- ?>
<?php if ($stockBajo): ?>
    <div class="alert alert-warning">
        <strong><i class="bi bi-exclamation-triangle"></i> Stock bajo el mínimo (<?= count($stockBajo) ?>):</strong>
        <?php foreach ($stockBajo as $s): ?>
            <span class="badge bg-warning text-dark me-1"><?= e($s['nombre_comercial']) ?>: <?= (int) $s['stock'] ?> / <?= (int) $s['stock_minimo'] ?></span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($porVencer): ?>
    <div class="alert alert-danger">
        <strong><i class="bi bi-calendar-x"></i> Lotes vencidos o que vencen en <?= (int) $diasAlerta ?> días (<?= count($porVencer) ?>):</strong>
        <?php foreach ($porVencer as $l): ?>
            <span class="badge bg-<?= $l['dias_restantes'] < 0 ? 'danger' : 'light text-dark border' ?> me-1">
                <?= e($l['nombre_comercial']) ?> · Lote <?= e($l['numero_lote']) ?> ·
                <?= $l['dias_restantes'] < 0 ? 'vencido' : e($l['fecha_vencimiento']) ?> (<?= (int) $l['stock_actual'] ?> u.)
            </span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="GET" action="<?= e(url('farmacia')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por código, nombre o principio activo" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Buscar</button>
        <a href="<?= e(url('farmacia')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Código</th><th>Medicamento</th><th>Categoría</th><th class="text-end">Precio</th>
            <th class="text-end">Stock</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($medicamentos as $m): ?>
            <?php $bajo = (int) $m['stock'] < (int) $m['stock_minimo']; ?>
            <tr>
                <td><?= e($m['codigo']) ?></td>
                <td>
                    <?= e($m['nombre_comercial'] . ' ' . $m['concentracion']) ?>
                    <?= $m['requiere_receta'] ? '<span class="badge bg-info" title="Requiere receta">Rx</span>' : '' ?>
                    <br><small class="text-muted"><?= e($m['principio_activo'] . ($m['presentacion'] ? ' · ' . $m['presentacion'] : '')) ?></small>
                </td>
                <td><?= e($m['categoria']) ?></td>
                <td class="text-end"><?= number_format((float) $m['precio_venta'], 2) ?></td>
                <td class="text-end">
                    <span class="<?= $bajo ? 'text-danger fw-bold' : '' ?>"><?= (int) $m['stock'] ?></span>
                    <br><small class="text-muted">mín. <?= (int) $m['stock_minimo'] ?></small>
                </td>
                <td><span class="badge bg-<?= $m['estado'] ? 'success' : 'secondary' ?>"><?= $m['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('farmacia-lotes&medicamento=' . ((int) $m['id_medicamento']))) ?>" class="btn btn-sm btn-outline-secondary" title="Ver lotes"><i class="bi bi-box-seam"></i></a>
                    <a href="<?= e(url('farmacia-medicamento-editar&id=' . ((int) $m['id_medicamento']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('farmacia-medicamento-estado', ['id' => (int) $m['id_medicamento'], 'estado' => $m['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($m['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($m['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este medicamento?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$medicamentos): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay medicamentos.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
