<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<form method="POST" action="<?= e(url('configuracion-guardar')) ?>" enctype="multipart/form-data">
    <?= campoCsrf() ?>
    <div class="card mb-3">
        <div class="card-header">
            Datos de la clínica
            <small class="text-muted">— nombre, RUC, dirección, teléfono y logo aparecen en comprobantes y recetas</small>
        </div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Nombre de la clínica *</label>
                <input type="text" name="nombre_clinica" class="form-control" required value="<?= e(old('nombre_clinica', $config['nombre_clinica'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">RUC</label>
                <input type="text" name="ruc" class="form-control" maxlength="11" pattern="\d{11}" value="<?= e(old('ruc', $config['ruc'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Color principal *</label>
                <input type="color" name="color_primario" class="form-control form-control-color" value="<?= e(old('color_primario', $config['color_primario'] ?? '#0d6efd')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Dirección</label>
                <input type="text" name="direccion" class="form-control" value="<?= e(old('direccion', $config['direccion'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Teléfono</label>
                <input type="text" name="telefono" class="form-control" value="<?= e(old('telefono', $config['telefono'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e(old('email', $config['email'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Logo (JPG, PNG, WEBP o GIF, máx. 2 MB)</label>
                <input type="file" name="logo" class="form-control" accept="image/*">
            </div>
            <?php if (!empty($config['logo'])): ?>
                <div class="col-md-6">
                    <label class="form-label d-block">Logo actual</label>
                    <img src="<?= e(asset('images/logos/' . $config['logo'])) ?>" alt="Logo" style="max-height:60px">
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Facturación</div>
        <div class="card-body row g-3">
            <div class="col-md-2">
                <label class="form-label">Moneda *</label>
                <input type="text" name="moneda" class="form-control" required maxlength="5" placeholder="S/"
                       value="<?= e(old('moneda', $config['moneda'] ?? 'S/')) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">IGV (%) *</label>
                <input type="number" name="igv_porcentaje" class="form-control" required min="0" max="100" step="0.01"
                       value="<?= e(old('igv_porcentaje', $config['igv_porcentaje'] ?? '18.00')) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Serie factura *</label>
                <input type="text" name="serie_factura" class="form-control text-uppercase" required maxlength="4" pattern="[A-Za-z][A-Za-z0-9]{3}"
                       value="<?= e(old('serie_factura', $config['serie_factura'] ?? 'F001')) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Serie boleta *</label>
                <input type="text" name="serie_boleta" class="form-control text-uppercase" required maxlength="4" pattern="[A-Za-z][A-Za-z0-9]{3}"
                       value="<?= e(old('serie_boleta', $config['serie_boleta'] ?? 'B001')) ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input type="checkbox" name="precios_incluyen_igv" id="precios_incluyen_igv" class="form-check-input"
                           <?= oldCheck('precios_incluyen_igv', (bool) ($config['precios_incluyen_igv'] ?? 1)) ? 'checked' : '' ?>>
                    <label for="precios_incluyen_igv" class="form-check-label">Los precios ingresados ya incluyen IGV</label>
                </div>
            </div>
            <div class="col-12">
                <small class="text-muted">
                    Los cambios aplican a los comprobantes nuevos; los ya emitidos conservan sus montos e IGV.
                    Al cambiar una serie, su numeración empieza en 1 (cada serie tiene su propio correlativo).
                </small>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Módulos del sistema</div>
        <div class="card-body">
            <?php foreach ($listaModulos as $m): ?>
                <div class="form-check form-switch mb-2">
                    <input type="checkbox" class="form-check-input" id="mod_<?= e($m['codigo']) ?>"
                           name="modulos[]" value="<?= e($m['codigo']) ?>"
                           <?= ($m['es_nucleo'] || (hayAntiguo() ? in_array($m['codigo'], (array) old('modulos', []), true) : $m['estado'])) ? 'checked' : '' ?>
                           <?= $m['es_nucleo'] ? 'disabled' : '' ?>>
                    <label class="form-check-label" for="mod_<?= e($m['codigo']) ?>">
                        <i class="bi <?= e($m['icono']) ?>"></i> <?= e($m['nombre']) ?>
                        <?= $m['es_nucleo'] ? '<small class="text-muted">(obligatorio)</small>' : '' ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <button class="btn btn-primary">Guardar configuración</button>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>