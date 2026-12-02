<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';

$edad = (new DateTime($paciente['fecha_nacimiento']))->diff(new DateTime())->y;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?> <?= $historia ? '<small class="text-muted">' . e($historia['numero_historia']) . '</small>' : '' ?></h4>
    <a href="<?= e(url('historia-pacientes')) ?>" class="btn btn-secondary">Volver</a>
</div>

<div class="card mb-3"><div class="card-body">
    <strong><?= e($paciente['apellido_paterno'] . ' ' . $paciente['apellido_materno'] . ', ' . $paciente['nombres']) ?></strong>
    <span class="text-muted">(<?= e($paciente['tipo_documento'] . ' ' . $paciente['numero_documento']) ?>)</span><br>
    <small>
        <?= (int) $edad ?> años · Sexo: <?= e($paciente['sexo']) ?>
        <?= $paciente['grupo_sanguineo'] ? ' · Grupo: ' . e($paciente['grupo_sanguineo']) : '' ?>
        <?= $historia ? ' · Apertura: ' . e($historia['fecha_apertura']) : '' ?>
    </small>
    <?php if (!empty($historia['alergias'])): ?>
        <div class="alert alert-danger py-1 px-2 mt-2 mb-0"><i class="bi bi-exclamation-octagon"></i> <strong>Alergias:</strong> <?= e($historia['alergias']) ?></div>
    <?php endif; ?>
</div></div>

<?php if (!$historia): ?>
    <div class="alert alert-info">Este paciente aún no tiene historia clínica. Se crea cuando un médico la abre o lo atiende.</div>
<?php else: ?>
    <div class="card mb-3"><div class="card-body">
        <h5 class="card-title">Antecedentes</h5>
        <form method="POST" action="<?= e(url('historia-antecedentes-guardar')) ?>">
            <?= campoCsrf() ?>
            <input type="hidden" name="id_paciente" value="<?= (int) $paciente['id_paciente'] ?>">
            <fieldset class="row g-3" <?= $soloLectura ? 'disabled' : '' ?>>
                <?php foreach ($campos as $campo => $etiqueta): ?>
                    <div class="col-md-6">
                        <label class="form-label"><?= e($etiqueta) ?></label>
                        <textarea name="<?= e($campo) ?>" class="form-control" rows="2"><?= e($historia[$campo] ?? '') ?></textarea>
                    </div>
                <?php endforeach; ?>
                <?php if (!$soloLectura): ?>
                    <div class="col-12"><button class="btn btn-primary">Guardar antecedentes</button></div>
                <?php endif; ?>
            </fieldset>
        </form>
    </div></div>

    <div class="card"><div class="card-body">
        <h5 class="card-title">Consultas (<?= count($consultas) ?>)</h5>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr><th>Fecha</th><th>Doctor</th><th>Motivo</th><th>Diagnóstico</th><th class="text-end"></th></tr></thead>
                <tbody>
                <?php foreach ($consultas as $c): ?>
                    <tr>
                        <td><?= e(substr($c['fecha_hora'], 0, 16)) ?></td>
                        <td><?= e($c['medico']) ?></td>
                        <td><?= e(mb_strimwidth($c['motivo_consulta'], 0, 80, '…')) ?></td>
                        <td><?= e($c['diagnostico'] ?? '-') ?></td>
                        <td class="text-end">
                            <?php if ($c['id_cita']): ?>
                                <a href="<?= e(url('historia-consulta&cita=' . ((int) $c['id_cita']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$consultas): ?>
                    <tr><td colspan="5" class="text-center text-muted">Sin consultas registradas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div></div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
