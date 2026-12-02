<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
// $bloq: paciente, médico, fecha y horas bloqueados (lo decide CitaController::agendaBloqueada)
$bloq = $agendaBloqueada;
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<?php if ($bloq): ?>
    <div class="alert alert-info py-2">
        <i class="bi bi-lock"></i> Esta cita está <strong><?= e($estadoActual) ?></strong> o ya tiene triaje, consulta o comprobante:
        solo se pueden cambiar el seguro, el motivo y las observaciones. El estado se cambia desde el listado de citas.
    </div>
<?php endif; ?>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($cita ? 'cita-actualizar' : 'cita-guardar'))) ?>" class="row g-3"
      id="form_cita"
      data-hoy="<?= date('Y-m-d') ?>" data-ahora="<?= date('H:i') ?>"
      data-dias="<?= e(json_encode(HorarioMedico::DIAS, JSON_UNESCAPED_UNICODE)) ?>"
      data-horarios="<?= e($horariosJson) ?>">
    <?= campoCsrf() ?>
    <?php if ($cita): ?>
        <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Paciente *</label>
        <select name="id_paciente" id="id_paciente" class="form-select" required <?= $bloq ? 'disabled' : '' ?>>
            <option value="">Seleccione</option>
            <?php foreach ($pacientes as $p): ?>
                <option value="<?= (int) $p['id_paciente'] ?>" <?= old('id_paciente', $cita['id_paciente'] ?? 0) == $p['id_paciente'] ? 'selected' : '' ?>>
                    <?= e($p['numero_documento'] . ' - ' . $p['apellido_paterno'] . ' ' . $p['apellido_materno'] . ', ' . $p['nombres']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($bloq): ?>
            <!-- Un select deshabilitado no se envía: se manda el valor actual -->
            <input type="hidden" name="id_paciente" value="<?= (int) $cita['id_paciente'] ?>">
        <?php endif; ?>
    </div>
    <div class="col-md-6">
        <label class="form-label">Seguro</label>
        <!-- data-depende: solo muestra las opciones del paciente elegido (ver dashboard.js) -->
        <select name="id_paciente_seguro" class="form-select" data-depende="id_paciente">
            <option value="">Particular (sin seguro)</option>
            <?php foreach ($seguros as $s): ?>
                <option value="<?= (int) $s['id_paciente_seguro'] ?>" data-padre="<?= (int) $s['id_paciente'] ?>"
                    <?= old('id_paciente_seguro', $cita['id_paciente_seguro'] ?? 0) == $s['id_paciente_seguro'] ? 'selected' : '' ?>>
                    <?= e($s['nombre'] . ' - Póliza ' . $s['numero_poliza']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Doctor *</label>
        <select name="id_medico" id="id_medico" class="form-select" required <?= $bloq ? 'disabled' : '' ?>>
            <option value="">Seleccione</option>
            <?php foreach ($medicos as $m): ?>
                <option value="<?= (int) $m['id_medico'] ?>" <?= old('id_medico', $cita['id_medico'] ?? 0) == $m['id_medico'] ? 'selected' : '' ?>>
                    <?= e($m['nombre_completo'] . ' (' . ($m['especialidad'] ?? 'Sin especialidad') . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($bloq): ?>
            <input type="hidden" name="id_medico" value="<?= (int) $cita['id_medico'] ?>">
        <?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha *</label>
        <!-- Nueva: mínimo hoy. Edición: sin mínimo hasta que se cambie la fecha (js/citas.js) -->
        <input type="date" name="fecha_cita" id="fecha_cita" class="form-control" required <?= $bloq ? 'readonly' : '' ?>
               <?= $cita ? '' : 'min="' . date('Y-m-d') . '"' ?> value="<?= e(old('fecha_cita', $cita['fecha_cita'] ?? '')) ?>"
               data-original="<?= e($cita['fecha_cita'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Hora inicio *</label>
        <input type="time" name="hora_inicio" id="hora_inicio" class="form-control" required <?= $bloq ? 'readonly' : '' ?> value="<?= e(substr(old('hora_inicio', $cita['hora_inicio'] ?? ''), 0, 5)) ?>"
               data-original="<?= e(substr($cita['hora_inicio'] ?? '', 0, 5)) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Hora fin *</label>
        <input type="time" name="hora_fin" id="hora_fin" class="form-control" required <?= $bloq ? 'readonly' : '' ?> value="<?= e(substr(old('hora_fin', $cita['hora_fin'] ?? ''), 0, 5)) ?>">
    </div>
    <div class="col-12">
        <!-- Ayuda: horario del doctor para el día elegido (se llena con JavaScript) -->
        <div id="ayuda_horario" class="small text-muted"></div>
    </div>
    <?php if ($cita): ?>
        <div class="col-md-4">
            <!-- El estado sigue el ciclo de vida: se cambia con el botón "Estado" del listado, la llegada, el triaje o la consulta -->
            <label class="form-label">Estado</label>
            <input type="text" class="form-control" disabled value="<?= e($estadoActual) ?>">
        </div>
    <?php endif; ?>
    <div class="col-md-8">
        <label class="form-label">Motivo</label>
        <input type="text" name="motivo" class="form-control" maxlength="255" value="<?= e(old('motivo', $cita['motivo'] ?? '')) ?>">
    </div>
    <div class="col-12">
        <label class="form-label">Observaciones</label>
        <input type="text" name="observaciones" class="form-control" maxlength="255" value="<?= e(old('observaciones', $cita['observaciones'] ?? '')) ?>">
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('citas')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>

<script src="<?= e(asset('js/citas.js')) ?>"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>