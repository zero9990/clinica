<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <div>
        <a href="<?= e(url('cita-calendario')) ?>" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Calendario</a>
        <a href="<?= e(url('horario-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
    </div>
</div>

<form method="GET" action="<?= e(url('horarios')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <select name="medico" class="form-select">
            <option value="0">Todos los doctores</option>
            <?php foreach ($medicos as $m): ?>
                <option value="<?= (int) $m['id_medico'] ?>" <?= $idMedico === (int) $m['id_medico'] ? 'selected' : '' ?>><?= e($m['nombre_completo']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('horarios')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Doctor</th><th>Día</th><th>Horario</th><th class="text-end">Duración cita</th><th>Consultorio</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($horarios as $h): ?>
            <tr>
                <td><?= e($h['medico']) ?></td>
                <td><?= e($dias[(int) $h['dia_semana']] ?? $h['dia_semana']) ?></td>
                <td><?= e(substr($h['hora_inicio'], 0, 5) . ' - ' . substr($h['hora_fin'], 0, 5)) ?></td>
                <td class="text-end"><?= (int) $h['duracion_cita_min'] ?> min</td>
                <td><?= e($h['consultorio'] ?? '-') ?></td>
                <td><span class="badge bg-<?= $h['estado'] ? 'success' : 'secondary' ?>"><?= $h['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('horario-editar&id=' . ((int) $h['id_horario']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('horario-estado', ['id' => (int) $h['id_horario'], 'estado' => $h['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($h['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($h['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este horario?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$horarios): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay horarios registrados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
