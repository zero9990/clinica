<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($medicamento ? 'farmacia-medicamento-actualizar' : 'farmacia-medicamento-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($medicamento): ?>
        <input type="hidden" name="id_medicamento" value="<?= (int) $medicamento['id_medicamento'] ?>">
    <?php endif; ?>

    <div class="col-md-3">
        <label class="form-label">Código *</label>
        <input type="text" name="codigo" class="form-control" required maxlength="30" value="<?= e($medicamento['codigo'] ?? '') ?>">
    </div>
    <div class="col-md-5">
        <label class="form-label">Nombre comercial *</label>
        <input type="text" name="nombre_comercial" class="form-control" required maxlength="120" value="<?= e($medicamento['nombre_comercial'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Categoría *</label>
        <select name="id_categoria" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id_categoria'] ?>" <?= ($medicamento['id_categoria'] ?? 0) == $c['id_categoria'] ? 'selected' : '' ?>>
                    <?= e($c['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-5">
        <label class="form-label">Principio activo *</label>
        <input type="text" name="principio_activo" class="form-control" required maxlength="120" value="<?= e($medicamento['principio_activo'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Concentración</label>
        <input type="text" name="concentracion" class="form-control" maxlength="40" placeholder="500 mg" value="<?= e($medicamento['concentracion'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Forma farmacéutica</label>
        <input type="text" name="forma_farmaceutica" class="form-control" maxlength="40" placeholder="Tableta" value="<?= e($medicamento['forma_farmaceutica'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Presentación</label>
        <input type="text" name="presentacion" class="form-control" maxlength="60" placeholder="Caja x 100" value="<?= e($medicamento['presentacion'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Laboratorio</label>
        <input type="text" name="laboratorio" class="form-control" maxlength="100" value="<?= e($medicamento['laboratorio'] ?? '') ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label">Precio venta *</label>
        <input type="number" name="precio_venta" class="form-control" required min="0" step="0.01" value="<?= e($medicamento['precio_venta'] ?? '0.00') ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label">Stock mínimo *</label>
        <input type="number" name="stock_minimo" class="form-control" required min="0" step="1" value="<?= e($medicamento['stock_minimo'] ?? '10') ?>">
    </div>
    <div class="col-12">
        <div class="form-check form-check-inline">
            <input type="checkbox" name="requiere_receta" id="requiere_receta" class="form-check-input" <?= !empty($medicamento['requiere_receta']) ? 'checked' : '' ?>>
            <label for="requiere_receta" class="form-check-label">Requiere receta</label>
        </div>
        <div class="form-check form-check-inline">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$medicamento || $medicamento['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('farmacia')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
