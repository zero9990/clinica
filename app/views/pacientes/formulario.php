<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($paciente ? 'paciente-actualizar' : 'paciente-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($paciente): ?>
        <input type="hidden" name="id_paciente" value="<?= (int) $paciente['id_paciente'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label" for="id_tipo_documento">Tipo de documento *</label>
        <select name="id_tipo_documento" id="id_tipo_documento" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($tiposDocumento as $t): ?>
                <option value="<?= (int) $t['id_tipo_documento'] ?>" <?= old('id_tipo_documento', $paciente['id_tipo_documento'] ?? 0) == $t['id_tipo_documento'] ? 'selected' : '' ?>>
                    <?= e($t['abreviatura'] . ' - ' . $t['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="numero_documento">Número de documento *</label>
        <input type="text" name="numero_documento" id="numero_documento" class="form-control" required maxlength="12" pattern="[0-9]{8}" inputmode="numeric" aria-describedby="ayuda_documento" value="<?= e(old('numero_documento', $paciente['numero_documento'] ?? '')) ?>">
        <div id="ayuda_documento" class="form-text">DNI: 8 dígitos. Carné de extranjería: 9 a 12 caracteres. Pasaporte: 6 a 12.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento *</label>
        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control" required value="<?= e(old('fecha_nacimiento', $paciente['fecha_nacimiento'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="nombres">Nombres *</label>
        <input type="text" name="nombres" id="nombres" class="form-control" required value="<?= e(old('nombres', $paciente['nombres'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="apellido_paterno">Apellido paterno *</label>
        <input type="text" name="apellido_paterno" id="apellido_paterno" class="form-control" required value="<?= e(old('apellido_paterno', $paciente['apellido_paterno'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="apellido_materno">Apellido materno</label>
        <input type="text" name="apellido_materno" id="apellido_materno" class="form-control" value="<?= e(old('apellido_materno', $paciente['apellido_materno'] ?? '')) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="sexo">Sexo *</label>
        <select name="sexo" id="sexo" class="form-select" required>
            <option value="">Seleccione</option>
            <option value="M" <?= old('sexo', $paciente['sexo'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option>
            <option value="F" <?= old('sexo', $paciente['sexo'] ?? '') === 'F' ? 'selected' : '' ?>>Femenino</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="telefono">Teléfono</label>
        <input type="tel" name="telefono" id="telefono" class="form-control" pattern="[0-9]{9}" maxlength="9" inputmode="numeric" aria-describedby="ayuda_telefono" title="9 dígitos, solo números" value="<?= e(old('telefono', $paciente['telefono'] ?? '')) ?>">
        <div id="ayuda_telefono" class="form-text">9 dígitos, ej. 987654321</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="email">Email</label>
        <input type="email" name="email" id="email" class="form-control" value="<?= e(old('email', $paciente['email'] ?? '')) ?>">
    </div>
    <div class="col-md-9">
        <label class="form-label" for="direccion">Dirección</label>
        <input type="text" name="direccion" id="direccion" class="form-control" value="<?= e(old('direccion', $paciente['direccion'] ?? '')) ?>">
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= oldCheck('estado', !$paciente || $paciente['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('pacientes')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<script>
(function () {
    var tipo = document.getElementById('id_tipo_documento');
    var doc = document.getElementById('numero_documento');
    function ajustarDocumento() {
        if (tipo.value === '1') {
            doc.pattern = '[0-9]{8}'; doc.maxLength = 8; doc.inputMode = 'numeric'; doc.title = '8 dígitos';
        } else if (tipo.value === '2') {
            doc.pattern = '[A-Za-z0-9]{9,12}'; doc.maxLength = 12; doc.inputMode = 'text'; doc.title = '9 a 12 letras o números';
        } else {
            doc.pattern = '[A-Za-z0-9]{6,12}'; doc.maxLength = 12; doc.inputMode = 'text'; doc.title = '6 a 12 letras o números';
        }
    }
    tipo.addEventListener('change', ajustarDocumento);
    ajustarDocumento();
})();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>