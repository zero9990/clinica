<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<?php if (!$camas): ?>
    <div class="alert alert-warning">No hay camas disponibles ni reservadas en este momento.</div>
<?php endif; ?>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url('hospitalizacion-ingreso-guardar')) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <div class="col-md-6">
        <label class="form-label">Paciente *</label>
        <select name="id_paciente" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($pacientes as $p): ?>
                <option value="<?= (int) $p['id_paciente'] ?>">
                    <?= e($p['numero_documento'] . ' - ' . $p['apellido_paterno'] . ' ' . $p['apellido_materno'] . ', ' . $p['nombres']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Cama *</label>
        <select name="id_cama" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($camas as $c): ?>
                <option value="<?= (int) $c['id_cama'] ?>" <?= $idCama === (int) $c['id_cama'] ? 'selected' : '' ?>>
                    <?= e($c['area'] . ' · Hab. ' . $c['habitacion'] . ' · Cama ' . $c['codigo']) ?>
                    <?= $c['estado'] === 'RESERVADA' ? '(reservada)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Médico tratante *</label>
        <select name="id_medico" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($medicos as $m): ?>
                <option value="<?= (int) $m['id_medico'] ?>">
                    <?= e($m['nombre_completo'] . ' (' . ($m['especialidad'] ?? 'Sin especialidad') . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Diagnóstico de ingreso (CIE-10, opcional)</label>
        <input type="hidden" name="id_diagnostico_ingreso" id="id_diagnostico_ingreso">
        <!-- Autocompletado genérico (dashboard.js) -->
        <input type="text" class="form-control" placeholder="Código o descripción" autocomplete="off"
               data-autocompletar="<?= e(url('hospitalizacion-cie10-buscar')) ?>" data-campo="id_diagnostico_ingreso">
    </div>
    <div class="col-md-8">
        <label class="form-label">Motivo de ingreso *</label>
        <input type="text" name="motivo_ingreso" class="form-control" required maxlength="255">
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha y hora de ingreso *</label>
        <input type="datetime-local" name="fecha_ingreso" class="form-control" required
               max="<?= date('Y-m-d\TH:i') ?>" value="<?= date('Y-m-d\TH:i') ?>">
    </div>
    <div class="col-12">
        <label class="form-label">Observaciones</label>
        <textarea name="observaciones" class="form-control" rows="2"></textarea>
    </div>
    <div class="col-12">
        <button class="btn btn-primary" <?= $camas ? '' : 'disabled' ?>>Registrar ingreso</button>
        <a href="<?= e(url('hospitalizacion')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
