<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
</div>

<form method="GET" action="<?= e(url('historia')) ?>" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="date" name="fecha" class="form-control" value="<?= e($fecha) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('historia')) ?>" class="btn btn-link">Hoy</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Hora</th><th>Paciente</th><th>Doctor</th><th>Motivo</th><th>Prioridad</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($citas as $c): ?>
            <?php $prio = $prioridades[$c['nivel_prioridad'] ?? ''] ?? null; ?>
            <tr>
                <td><?= e(substr($c['hora_inicio'], 0, 5)) ?></td>
                <td><?= e($c['paciente']) ?><br><small class="text-muted"><?= e($c['numero_documento']) ?></small></td>
                <td><?= e($c['medico']) ?></td>
                <td><?= e($c['motivo']) ?></td>
                <td>
                    <?php if ($prio): ?>
                        <span class="badge bg-<?= e($prio[1]) ?>"><?= e($c['nivel_prioridad'] . ' ' . $prio[0]) ?></span>
                    <?php else: ?>
                        <span class="text-muted">Sin triaje</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge" style="background:<?= e($c['color'] ?? '#6c757d') ?>;color:<?= colorTexto($c['color'] ?? '#6c757d') ?>"><?= e($c['estado']) ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('historia-consulta&cita=' . ((int) $c['id_cita']))) ?>"
                       class="btn btn-sm <?= $c['id_consulta'] ? 'btn-outline-primary' : 'btn-primary' ?>">
                        <i class="bi bi-<?= $c['id_consulta'] ? 'eye' : 'clipboard2-pulse' ?>"></i>
                        <?= $c['id_consulta'] ? 'Ver consulta' : 'Atender' ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$citas): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay pacientes por atender en esta fecha.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
