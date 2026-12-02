<?php
// Recetas de la consulta: crear, agregar/quitar medicamentos y anular
class RecetaController extends Controller
{
    private Receta $recetaModel;
    private Consulta $consultaModel;
    private Medicamento $medicamentoModel;
    private Cita $citaModel;
    private array $roles = ['Administrador', 'Médico'];

    public function __construct(PDO $conexion)
    {
        $this->recetaModel = new Receta($conexion);
        $this->consultaModel = new Consulta($conexion);
        $this->medicamentoModel = new Medicamento($conexion);
        $this->citaModel = new Cita($conexion);
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $this->soloPost('historia');

        $idConsulta = (int) ($_POST['id_consulta'] ?? 0);
        $consulta = $idConsulta > 0 ? $this->consultaModel->buscarPorId($idConsulta) : null;
        if (!$consulta || !$this->puedeEditar((int) $consulta['id_medico'])) {
            mensaje('Consulta no encontrada o no es tu paciente.', 'error');
            redirigir('historia');
        }
        $this->exigirCitaAbierta($consulta['id_cita']);

        $vigencia = (int) ($_POST['vigencia_dias'] ?? 30);
        $indicaciones = trim($_POST['indicaciones_generales'] ?? '') ?: null;

        if ($vigencia < 1 || $vigencia > 365) {
            mensaje('La vigencia debe estar entre 1 y 365 días.', 'error');
        } else {
            try {
                $idReceta = $this->recetaModel->crear($idConsulta, $vigencia, $indicaciones);
                auditar('crear', 'historia/recetas', $idReceta,
                    ['id_consulta' => $idConsulta, 'vigencia_dias' => $vigencia, 'indicaciones_generales' => $indicaciones]);
                mensaje('Receta emitida. Ahora agrega sus medicamentos.');
            } catch (PDOException $e) {
                mensaje('No se pudo emitir la receta.', 'error');
            }
        }
        redirigir('historia-consulta&cita=' . $consulta['id_cita'] . '#recetas');
    }

    public function agregarItem(): void
    {
        requerirRol($this->roles);
        $this->soloPost('historia');
        $receta = $this->recetaEditable((int) ($_POST['id_receta'] ?? 0));

        $datos = [
            'id_receta'          => (int) $receta['id_receta'],
            'id_medicamento'     => (int) ($_POST['id_medicamento'] ?? 0),
            'dosis'              => trim($_POST['dosis'] ?? ''),
            'via_administracion' => trim($_POST['via_administracion'] ?? '') ?: null,
            'frecuencia'         => trim($_POST['frecuencia'] ?? ''),
            'duracion_dias'      => (int) ($_POST['duracion_dias'] ?? 0),
            'cantidad_total'     => (int) ($_POST['cantidad_total'] ?? 0),
            'indicaciones'       => trim($_POST['indicaciones'] ?? '') ?: null,
        ];

        $medicamento = $datos['id_medicamento'] > 0 ? $this->medicamentoModel->buscarPorId($datos['id_medicamento']) : null;
        if (!$medicamento || !$medicamento['estado']) {
            mensaje('Elige un medicamento activo.', 'error');
        } elseif ($datos['dosis'] === '' || $datos['frecuencia'] === '' || $datos['duracion_dias'] < 1 || $datos['cantidad_total'] < 1) {
            mensaje('Completa dosis, frecuencia, duración (días) y cantidad total.', 'error');
        } else {
            try {
                $nuevoId = $this->recetaModel->agregarItem($datos);
                auditar('crear', 'historia/recetas_detalle', $nuevoId, $datos);
                mensaje('Medicamento agregado a la receta.');
            } catch (PDOException $e) {
                mensaje('No se pudo agregar el medicamento.', 'error');
            }
        }
        redirigir('historia-consulta&cita=' . $receta['id_cita'] . '#recetas');
    }

    public function quitarItem(): void
    {
        requerirRol($this->roles);
        $receta = $this->recetaEditable((int) ($_POST['receta'] ?? 0));
        $idDetalle = (int) ($_POST['id'] ?? 0);

        if ($idDetalle > 0) {
            $this->recetaModel->quitarItem($idDetalle, (int) $receta['id_receta']);
            auditar('eliminar', 'historia/recetas_detalle', $idDetalle, ['id_receta' => (int) $receta['id_receta']]);
            mensaje('Medicamento quitado de la receta.');
        }
        redirigir('historia-consulta&cita=' . $receta['id_cita'] . '#recetas');
    }

    public function anular(): void
    {
        requerirRol($this->roles);
        $receta = $this->recetaEditable((int) ($_POST['id'] ?? 0));
        $this->recetaModel->anular((int) $receta['id_receta']);
        auditar('anular', 'historia/recetas', (int) $receta['id_receta'], 'Receta ' . $receta['numero_receta']);
        mensaje('Receta anulada.');
        redirigir('historia-consulta&cita=' . $receta['id_cita'] . '#recetas');
    }

    // Receta imprimible (la pueden ver también enfermería y farmacia)
    public function imprimir(): void
    {
        requerirRol(['Administrador', 'Médico', 'Enfermería', 'Farmacéutico']);
        $id = (int) ($_GET['id'] ?? 0);
        $receta = $id > 0 ? $this->recetaModel->datosImpresion($id) : null;

        if (!$receta) {
            mensaje('Receta no encontrada.', 'error');
            redirigir('dashboard');
        }

        $items = $this->recetaModel->items($id);
        $titulo = 'Receta ' . $receta['numero_receta'];
        require_once __DIR__ . '/../views/historia/receta_imprimir.php';
    }

    // Solo se modifican recetas EMITIDAS (sin dispensar) del propio médico
    private function recetaEditable(int $idReceta): array
    {
        $receta = $idReceta > 0 ? $this->recetaModel->buscarPorId($idReceta) : null;

        if (!$receta || !$this->puedeEditar((int) $receta['id_medico'])) {
            mensaje('Receta no encontrada o no es tu paciente.', 'error');
            redirigir('historia');
        }
        if ($receta['estado'] !== 'EMITIDA') {
            mensaje('La receta ya fue dispensada o anulada; no se puede modificar.', 'error');
            redirigir('historia-consulta&cita=' . $receta['id_cita'] . '#recetas');
        }
        $this->exigirCitaAbierta($receta['id_cita']);
        return $receta;
    }

    // Ciclo de vida: no hay recetas en citas canceladas o en las que el paciente no asistió
    private function exigirCitaAbierta($idCita): void
    {
        $estado = $idCita ? $this->citaModel->nombreEstado((int) $idCita) : '';
        if (in_array($estado, Cita::ESTADOS_CERRADOS, true)) {
            mensaje('La cita está "' . $estado . '": no se pueden emitir ni modificar recetas.', 'error');
            redirigir('historia-consulta&cita=' . (int) $idCita . '#recetas');
        }
    }

    private function puedeEditar(int $idMedico): bool
    {
        return $this->consultaModel->puedeEditar(
            $idMedico, (int) $_SESSION['usuario']['id_usuario'], $_SESSION['usuario']['rol']
        );
    }
}
