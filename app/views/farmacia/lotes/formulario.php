<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($lote ? 'farmacia-lote-actualizar' : 'farmacia-lote-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($lote): ?>
        <input type="hidden" name="id_lote" value="<?= (int) $lote['id_lote'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Medicamento *</label>
        <!-- El medicamento no se cambia al editar: el lote le pertenece -->
        <select name="id_medicamento" class="form-select" required <?= $lote ? 'disabled' : '' ?>>
            <option value="">Seleccione</option>
            <?php foreach ($medicamentos as $m): ?>
                <option value="<?= (int) $m['id_medicamento'] ?>" <?= ($lote['id_medicamento'] ?? 0) == $m['id_medicamento'] ? 'selected' : '' ?>>
                    <?= e($m['codigo'] . ' - ' . $m['nombre_comercial'] . ' ' . $m['concentracion']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Proveedor *</label>
        <select name="id_proveedor" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($proveedores as $p): ?>
                <option value="<?= (int) $p['id_proveedor'] ?>" <?= ($lote['id_proveedor'] ?? 0) == $p['id_proveedor'] ? 'selected' : '' ?>>
                    <?= e($p['razon_social']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Número de lote *</label>
        <input type="text" name="numero_lote" class="form-control" required maxlength="40" value="<?= e($lote['numero_lote'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha de ingreso</label>
        <input type="date" name="fecha_ingreso" class="form-control" value="<?= e($lote['fecha_ingreso'] ?? date('Y-m-d')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha de vencimiento *</label>
        <input type="date" name="fecha_vencimiento" class="form-control" required value="<?= e($lote['fecha_vencimiento'] ?? '') ?>">
    </div>
    <?php if ($lote): ?>
        <div class="col-md-4">
            <label class="form-label">Cantidad inicial</label>
            <input type="number" class="form-control" disabled value="<?= (int) $lote['cantidad_inicial'] ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Stock actual * <small class="text-muted">(ajuste)</small></label>
            <input type="number" name="stock_actual" class="form-control" required min="0" max="<?= (int) $lote['cantidad_inicial'] ?>" value="<?= (int) $lote['stock_actual'] ?>">
        </div>
    <?php else: ?>
        <div class="col-md-4">
            <label class="form-label">Cantidad inicial *</label>
            <input type="number" name="cantidad_inicial" class="form-control" required min="1" step="1">
        </div>
    <?php endif; ?>
    <div class="col-md-4">
        <label class="form-label">Precio de compra (unidad) *</label>
        <input type="number" name="precio_compra" class="form-control" required min="0" step="0.01" value="<?= e($lote['precio_compra'] ?? '') ?>">
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('farmacia-lotes')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
