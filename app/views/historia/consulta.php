<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';

$edad = (new DateTime($cita['fecha_nacimiento']))->diff(new DateTime($cita['fecha_cita']))->y;
$colorReceta = ['EMITIDA' => 'primary', 'DISPENSADA_PARCIAL' => 'warning', 'DISPENSADA' => 'success', 'ANULADA' => 'secondary'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?> <?= $soloLectura ? '<span class="badge bg-secondary">Solo lectura</span>' : '' ?></h4>
    <a href="<?= e(url('historia')) ?>" class="btn btn-secondary">Volver</a>
</div>

<?php if (!empty($avisoConsulta)): ?>
    <!-- Ciclo de vida de la cita: explica por qué la consulta está en solo lectura -->
    <div class="alert alert-warning py-2"><i class="bi bi-info-circle"></i> <?= e($avisoConsulta) ?></div>
<?php endif; ?>

<?php // ----- Paciente ----- ?>
<div class="card mb-3"><div class="card-body">
    <strong><?= e($cita['paciente']) ?></strong> <span class="text-muted">(<?= e($cita['numero_documento']) ?>)</span>
    <?php if ($historia): ?>
        · <a href="<?= e(url('historia-ver&paciente=' . ((int) $cita['id_paciente']))) ?>"><?= e($historia['numero_historia']) ?></a>
    <?php endif; ?><br>
    <small>
        <?= (int) $edad ?> años · Sexo: <?= e($cita['sexo']) ?>
        <?= $cita['grupo_sanguineo'] ? ' · Grupo: ' . e($cita['grupo_sanguineo']) : '' ?>
        · Cita: <?= e($cita['fecha_cita'] . ' ' . substr($cita['hora_inicio'], 0, 5)) ?>
        · Doctor: <?= e($cita['medico']) ?> · Estado: <?= e($cita['estado']) ?>
    </small>
    <?php if (!empty($historia['alergias'])): ?>
        <div class="alert alert-danger py-1 px-2 mt-2 mb-0"><i class="bi bi-exclamation-octagon"></i> <strong>Alergias:</strong> <?= e($historia['alergias']) ?></div>
    <?php endif; ?>
    <?php if (!empty($historia['medicacion_habitual'])): ?>
        <div class="small mt-1"><strong>Medicación habitual:</strong> <?= e($historia['medicacion_habitual']) ?></div>
    <?php endif; ?>
</div></div>

<?php // ----- Triaje de la cita ----- ?>
<div class="card mb-3"><div class="card-body">
    <h6 class="card-title"><i class="bi bi-heart-pulse"></i> Triaje</h6>
    <?php if ($triaje): ?>
        <?php $prio = $prioridades[$triaje['nivel_prioridad'] ?? ''] ?? null; ?>
        <div class="d-flex flex-wrap gap-3 small">
            <span>Peso: <strong><?= e($triaje['peso_kg']) ?> kg</strong></span>
            <span>Talla: <strong><?= e($triaje['talla_cm']) ?> cm</strong></span>
            <span>IMC: <strong><?= e($triaje['imc']) ?></strong></span>
            <span>T°: <strong><?= e($triaje['temperatura_c']) ?> °C</strong></span>
            <span>PA: <strong><?= e($triaje['presion_sistolica'] . '/' . $triaje['presion_diastolica']) ?> mmHg</strong></span>
            <span>FC: <strong><?= e($triaje['frecuencia_cardiaca']) ?> lpm</strong></span>
            <span>FR: <strong><?= e($triaje['frecuencia_respiratoria']) ?> rpm</strong></span>
            <span>SatO2: <strong><?= e($triaje['saturacion_o2']) ?>%</strong></span>
            <?php if ($prio): ?><span class="badge bg-<?= e($prio[1]) ?>"><?= e($triaje['nivel_prioridad'] . ' ' . $prio[0]) ?></span><?php endif; ?>
        </div>
        <?php if ($triaje['observaciones']): ?><div class="small text-muted mt-1"><?= e($triaje['observaciones']) ?></div><?php endif; ?>
    <?php else: ?>
        <span class="text-muted small">Esta cita no tiene triaje registrado.</span>
    <?php endif; ?>
</div></div>

<?php // ----- Consulta ----- ?>
<div class="card mb-3"><div class="card-body">
    <h6 class="card-title"><i class="bi bi-clipboard2-pulse"></i> Consulta</h6>
    <?php if (!$consulta && $soloLectura): ?>
        <span class="text-muted small">Aún no se ha registrado la consulta.</span>
    <?php else: ?>
        <form method="POST" action="<?= e(url('historia-consulta-guardar')) ?>">
            <?= campoCsrf() ?>
            <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">
            <fieldset class="row g-3" <?= $soloLectura ? 'disabled' : '' ?>>
                <div class="col-12">
                    <label class="form-label">Motivo de consulta *</label>
                    <textarea name="motivo_consulta" class="form-control" rows="2" required><?= e($consulta['motivo_consulta'] ?? $cita['motivo'] ?? '') ?></textarea>
                </div>
                <?php foreach ($campos as $campo => $etiqueta): ?>
                    <div class="col-md-6">
                        <label class="form-label"><?= e($etiqueta) ?></label>
                        <textarea name="<?= e($campo) ?>" class="form-control" rows="3"><?= e($consulta[$campo] ?? '') ?></textarea>
                    </div>
                <?php endforeach; ?>
                <div class="col-md-3">
                    <label class="form-label">Próxima cita</label>
                    <input type="date" name="proxima_cita" class="form-control" min="<?= e(date('Y-m-d', strtotime($cita['fecha_cita'] . ' +1 day'))) ?>"
                           value="<?= e($consulta['proxima_cita'] ?? '') ?>">
                </div>
                <?php if (!$soloLectura): ?>
                    <div class="col-md-9 d-flex align-items-end gap-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="finalizar" value="1" id="finalizar">
                            <label class="form-check-label" for="finalizar">Finalizar atención (la cita pasa a "Atendida")</label>
                        </div>
                        <button class="btn btn-primary ms-auto">Guardar consulta</button>
                    </div>
                <?php endif; ?>
            </fieldset>
        </form>
    <?php endif; ?>
</div></div>

<?php if ($consulta): ?>
    <?php // ----- Diagnósticos ----- ?>
    <div class="card mb-3" id="diagnosticos"><div class="card-body">
        <h6 class="card-title"><i class="bi bi-journal-medical"></i> Diagnósticos CIE-10</h6>
        <table class="table table-sm align-middle">
            <thead><tr><th>Código</th><th>Descripción</th><th>Tipo</th><th>Observación</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($diagnosticos as $d): ?>
                <tr>
                    <td><?= e($d['codigo_cie10']) ?></td>
                    <td><?= e($d['descripcion']) ?> <?= $d['es_principal'] ? '<span class="badge bg-primary">Principal</span>' : '' ?></td>
                    <td><?= e($d['tipo']) ?></td>
                    <td><?= e($d['observacion']) ?></td>
                    <td class="text-end">
                        <?php if (!$soloLectura): ?>
                            <?= botonPost('historia-consulta-diagnostico-quitar',
                                ['consulta' => (int) $consulta['id_consulta'], 'diagnostico' => (int) $d['id_diagnostico']],
                                '<i class="bi bi-x-lg"></i>', ['clase' => 'btn btn-sm btn-outline-danger', 'confirmar' => '¿Quitar este diagnóstico?']) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$diagnosticos): ?>
                <tr><td colspan="5" class="text-muted">Sin diagnósticos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <?php if (!$soloLectura): ?>
            <form method="POST" action="<?= e(url('historia-consulta-diagnostico-agregar')) ?>" class="row g-2 align-items-end">
                <?= campoCsrf() ?>
                <input type="hidden" name="id_consulta" value="<?= (int) $consulta['id_consulta'] ?>">
                <input type="hidden" name="id_diagnostico" id="id_diagnostico">
                <div class="col-md-5">
                    <label class="form-label">Buscar CIE-10 (código o descripción)</label>
                    <!-- Autocompletado genérico (dashboard.js): llena id_diagnostico al elegir -->
                    <input type="text" class="form-control" placeholder="Ej. J06 o faringitis" autocomplete="off"
                           data-autocompletar="<?= e(url('historia-cie10-buscar')) ?>" data-campo="id_diagnostico">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipo</label>
                    <select name="tipo" class="form-select">
                        <?php foreach ($tiposDiagnostico as $t): ?>
                            <option value="<?= e($t) ?>"><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Observación</label>
                    <input type="text" name="observacion" class="form-control" maxlength="255">
                </div>
                <div class="col-md-2">
                    <div class="form-check mb-1">
                        <input type="checkbox" class="form-check-input" name="es_principal" id="es_principal" <?= $diagnosticos ? '' : 'checked' ?>>
                        <label class="form-check-label" for="es_principal">Principal</label>
                    </div>
                    <button class="btn btn-outline-primary w-100">Agregar</button>
                </div>
            </form>
        <?php endif; ?>
    </div></div>

    <?php // ----- Recetas ----- ?>
    <div class="card mb-3" id="recetas"><div class="card-body">
        <h6 class="card-title"><i class="bi bi-prescription2"></i> Recetas</h6>

        <?php if (!$medicamentos && !$soloLectura): ?>
            <div class="alert alert-warning py-2">
                No hay medicamentos activos en Farmacia. Puedes emitir la receta con indicaciones generales;
                para agregar medicamentos, primero regístralos en Farmacia.
            </div>
        <?php endif; ?>

        <?php foreach ($recetas as $r): ?>
            <?php $editable = !$soloLectura && $r['estado'] === 'EMITIDA'; ?>
            <div class="border rounded p-2 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <strong><?= e($r['numero_receta']) ?></strong>
                        <span class="badge bg-<?= $colorReceta[$r['estado']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $r['estado'])) ?></span>
                        <small class="text-muted">Emitida <?= e($r['fecha_emision']) ?> · vence <?= e($r['vence']) ?></small>
                    </div>
                    <div>
                        <a href="<?= e(url('historia-receta-imprimir&id=' . ((int) $r['id_receta']))) ?>" target="_blank"
                           class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Imprimir</a>
                        <?php if ($editable): ?>
                            <?= botonPost('historia-receta-anular', ['id' => (int) $r['id_receta']], '<i class="bi bi-x-circle"></i> Anular',
                                ['clase' => 'btn btn-sm btn-outline-danger', 'confirmar' => '¿Anular esta receta?']) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($r['indicaciones_generales']): ?>
                    <div class="small mb-2"><strong>Indicaciones:</strong> <?= e($r['indicaciones_generales']) ?></div>
                <?php endif; ?>

                <table class="table table-sm mb-2">
                    <thead><tr><th>Medicamento</th><th>Dosis</th><th>Vía</th><th>Frecuencia</th><th>Días</th><th>Cant.</th><th>Indicaciones</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($r['items'] as $i): ?>
                        <tr>
                            <td><?= e($i['nombre_comercial'] . ' ' . $i['concentracion']) ?></td>
                            <td><?= e($i['dosis']) ?></td>
                            <td><?= e($i['via_administracion']) ?></td>
                            <td><?= e($i['frecuencia']) ?></td>
                            <td><?= (int) $i['duracion_dias'] ?></td>
                            <td><?= (int) $i['cantidad_total'] ?></td>
                            <td><?= e($i['indicaciones']) ?></td>
                            <td class="text-end">
                                <?php if ($editable): ?>
                                    <?= botonPost('historia-receta-item-quitar', ['receta' => (int) $r['id_receta'], 'id' => (int) $i['id_detalle_receta']],
                                        '<i class="bi bi-x-lg"></i>', ['clase' => 'btn btn-sm btn-outline-danger', 'confirmar' => '¿Quitar este medicamento?']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$r['items']): ?>
                        <tr><td colspan="8" class="text-muted">Sin medicamentos.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>

                <?php if ($editable && $medicamentos): ?>
                    <form method="POST" action="<?= e(url('historia-receta-item-agregar')) ?>" class="row g-2 align-items-end">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="id_receta" value="<?= (int) $r['id_receta'] ?>">
                        <div class="col-md-3">
                            <select name="id_medicamento" class="form-select form-select-sm" required>
                                <option value="">Medicamento</option>
                                <?php foreach ($medicamentos as $m): ?>
                                    <option value="<?= (int) $m['id_medicamento'] ?>"><?= e($m['nombre_comercial'] . ' ' . $m['concentracion']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1"><input type="text" name="dosis" class="form-control form-control-sm" placeholder="Dosis *" required maxlength="60"></div>
                        <div class="col-md-1"><input type="text" name="via_administracion" class="form-control form-control-sm" placeholder="Vía" maxlength="40"></div>
                        <div class="col-md-2"><input type="text" name="frecuencia" class="form-control form-control-sm" placeholder="Frecuencia *" required maxlength="60"></div>
                        <div class="col-md-1"><input type="number" name="duracion_dias" class="form-control form-control-sm" placeholder="Días *" required min="1"></div>
                        <div class="col-md-1"><input type="number" name="cantidad_total" class="form-control form-control-sm" placeholder="Cant. *" required min="1"></div>
                        <div class="col-md-2"><input type="text" name="indicaciones" class="form-control form-control-sm" placeholder="Indicaciones" maxlength="255"></div>
                        <div class="col-md-1"><button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-plus-lg"></i></button></div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (!$recetas): ?>
            <p class="text-muted small">Sin recetas.</p>
        <?php endif; ?>

        <?php if (!$soloLectura): ?>
            <form method="POST" action="<?= e(url('historia-receta-crear')) ?>" class="row g-2 align-items-end">
                <?= campoCsrf() ?>
                <input type="hidden" name="id_consulta" value="<?= (int) $consulta['id_consulta'] ?>">
                <div class="col-md-2">
                    <label class="form-label">Vigencia (días)</label>
                    <input type="number" name="vigencia_dias" class="form-control" min="1" max="365" value="30" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Indicaciones generales</label>
                    <input type="text" name="indicaciones_generales" class="form-control">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-success w-100"><i class="bi bi-plus-lg"></i> Nueva receta</button>
                </div>
            </form>
        <?php endif; ?>
    </div></div>
<?php elseif (!$soloLectura): ?>
    <div class="alert alert-info">Guarda la consulta para poder agregar diagnósticos y recetas.</div>
<?php endif; ?>

<?php // ----- Consultas anteriores ----- ?>
<?php if ($anteriores): ?>
    <div class="card mb-3"><div class="card-body">
        <h6 class="card-title"><i class="bi bi-clock-history"></i> Consultas anteriores</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th>Fecha</th><th>Doctor</th><th>Motivo</th><th>Diagnóstico</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($anteriores as $a): ?>
                <tr>
                    <td><?= e(substr($a['fecha_hora'], 0, 10)) ?></td>
                    <td><?= e($a['medico']) ?></td>
                    <td><?= e(mb_strimwidth($a['motivo_consulta'], 0, 60, '…')) ?></td>
                    <td><?= e($a['diagnostico'] ?? '-') ?></td>
                    <td class="text-end">
                        <?php if ($a['id_cita']): ?>
                            <a href="<?= e(url('historia-consulta&cita=' . ((int) $a['id_cita']))) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
