<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($diagnostico ? 'historia-diagnostico-actualizar' : 'historia-diagnostico-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($diagnostico): ?>
        <input type="hidden" name="id_diagnostico" value="<?= (int) $diagnostico['id_diagnostico'] ?>">
    <?php endif; ?>

    <div class="col-md-3">
        <label class="form-label">Código CIE-10 *</label>
        <input type="text" name="codigo_cie10" class="form-control text-uppercase" required maxlength="10"
               placeholder="J06.9" pattern="[A-Za-z]\d{2}(\.\d{1,2})?" value="<?= e($diagnostico['codigo_cie10'] ?? '') ?>">
    </div>
    <div class="col-md-9">
        <label class="form-label">Descripción *</label>
        <input type="text" name="descripcion" class="form-control" required maxlength="255" value="<?= e($diagnostico['descripcion'] ?? '') ?>">
    </div>
    <div class="col-md-9">
        <label class="form-label">Capítulo</label>
        <input type="text" name="capitulo" class="form-control" maxlength="100" placeholder="Enfermedades del sistema respiratorio" value="<?= e($diagnostico['capitulo'] ?? '') ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$diagnostico || $diagnostico['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('historia-diagnosticos')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
