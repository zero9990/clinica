<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($horario ? 'horario-actualizar' : 'horario-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($horario): ?>
        <input type="hidden" name="id_horario" value="<?= (int) $horario['id_horario'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Doctor *</label>
        <select name="id_medico" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($medicos as $m): ?>
                <option value="<?= (int) $m['id_medico'] ?>" <?= ($horario['id_medico'] ?? 0) == $m['id_medico'] ? 'selected' : '' ?>>
                    <?= e($m['nombre_completo'] . ' (' . ($m['especialidad'] ?? 'Sin especialidad') . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Día *</label>
        <select name="dia_semana" class="form-select" required>
            <?php foreach ($dias as $num => $nombre): ?>
                <option value="<?= (int) $num ?>" <?= (int) ($horario['dia_semana'] ?? 1) === $num ? 'selected' : '' ?>><?= e($nombre) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Consultorio</label>
        <input type="text" name="consultorio" class="form-control" maxlength="30" value="<?= e($horario['consultorio'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Hora inicio *</label>
        <input type="time" name="hora_inicio" class="form-control" required value="<?= e(substr($horario['hora_inicio'] ?? '', 0, 5)) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Hora fin *</label>
        <input type="time" name="hora_fin" class="form-control" required value="<?= e(substr($horario['hora_fin'] ?? '', 0, 5)) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Duración de cada cita (min) *</label>
        <input type="number" name="duracion_cita_min" class="form-control" required min="5" max="480" step="5" value="<?= (int) ($horario['duracion_cita_min'] ?? 20) ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$horario || $horario['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
        <small class="text-muted">Para atender en dos turnos el mismo día (ej. mañana y tarde), registra dos bloques.</small>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('horarios')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
