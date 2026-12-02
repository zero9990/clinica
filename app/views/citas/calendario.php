<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
// Datos preparados en CitaController::calendario(): $urlAnterior, $urlHoy, $urlSiguiente, $sombra, $porCelda
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0"><?= e($titulo) ?></h4>
    <div>
        <a href="<?= e(url('citas')) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> Lista</a>
        <a href="<?= e(url('cita-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Agendar</a>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="btn-group">
        <a href="<?= e($urlAnterior) ?>" class="btn btn-outline-secondary" title="Semana anterior"><i class="bi bi-chevron-left"></i></a>
        <a href="<?= e($urlHoy) ?>" class="btn btn-outline-secondary">Hoy</a>
        <a href="<?= e($urlSiguiente) ?>" class="btn btn-outline-secondary" title="Semana siguiente"><i class="bi bi-chevron-right"></i></a>
    </div>
    <strong><?= e(date('d/m/Y', strtotime($dias[0])) . ' – ' . date('d/m/Y', strtotime($dias[6]))) ?></strong>
    <form method="GET" action="<?= e(url('cita-calendario')) ?>" class="d-flex gap-2">
        <input type="hidden" name="semana" value="<?= e($dias[0]) ?>">
        <select name="medico" class="form-select" onchange="this.form.submit()">
            <option value="0">Todos los doctores</option>
            <?php foreach ($medicos as $m): ?>
                <option value="<?= (int) $m['id_medico'] ?>" <?= $idMedico === (int) $m['id_medico'] ? 'selected' : '' ?>><?= e($m['nombre_completo']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php // Leyenda de estados ?>
<div class="d-flex flex-wrap gap-2 mb-2 small">
    <?php foreach ($estados as $es): ?>
        <span><span class="badge" style="background:<?= e($es['color'] ?? '#6c757d') ?>">&nbsp;</span> <?= e($es['nombre']) ?></span>
    <?php endforeach; ?>
    <?php if ($idMedico > 0): ?>
        <span><span class="badge border" style="background:#e8f5e9">&nbsp;</span> Horario de atención</span>
    <?php endif; ?>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-bordered table-sm mb-0" style="table-layout:fixed; min-width:900px">
        <thead class="table-light"><tr>
            <th style="width:60px"></th>
            <?php foreach ($dias as $n => $fecha): ?>
                <th class="text-center <?= $fecha === $hoy ? 'bg-primary text-white' : '' ?>">
                    <?= e($nombresDias[$n + 1]) ?><br><small><?= e(date('d/m', strtotime($fecha))) ?></small>
                </th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php for ($hora = $horaMin; $hora < $horaMax; $hora++): ?>
            <tr>
                <th class="text-muted small text-end align-top"><?= sprintf('%02d:00', $hora) ?></th>
                <?php foreach ($dias as $n => $fecha): ?>
                    <td class="align-top p-1" style="height:48px;<?= isset($sombra[$n + 1][$hora]) ? 'background:#e8f5e9' : '' ?>">
                        <?php foreach ($porCelda[$fecha][$hora] ?? [] as $c): ?>
                            <a href="<?= e(url('cita-editar&id=' . ((int) $c['id_cita']))) ?>"
                               class="d-block rounded px-1 mb-1 small text-white text-decoration-none text-truncate"
                               style="background:<?= e($c['color'] ?? '#6c757d') ?>"
                               title="<?= e(substr($c['hora_inicio'], 0, 5) . '–' . substr($c['hora_fin'], 0, 5) . ' · ' . $c['paciente'] . ' · ' . $c['medico'] . ' · ' . $c['estado'] . ($c['motivo'] ? ' · ' . $c['motivo'] : '')) ?>">
                                <strong><?= e(substr($c['hora_inicio'], 0, 5)) ?></strong> <?= e($c['paciente']) ?>
                                <?php if (!$idMedico): ?><br><span class="opacity-75"><?= e($c['medico']) ?></span><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
</div></div>
<p class="small text-muted mt-2">
    <?= count($citas) ?> cita<?= count($citas) === 1 ? '' : 's' ?> en la semana. Pasa el cursor sobre una cita para ver el detalle; haz clic para editarla.
</p>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
