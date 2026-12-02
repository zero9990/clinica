<?php
class DispensacionController extends Controller
{
    private Dispensacion $dispensacionModel;
    private Medicamento $medicamentoModel;
    private Lote $loteModel;
    private Cita $citaModel;
    private array $roles = ['Administrador', 'Farmacéutico'];

    public function __construct(PDO $conexion)
    {
        $this->dispensacionModel = new Dispensacion($conexion);
        $this->medicamentoModel = new Medicamento($conexion);
        $this->loteModel = new Lote($conexion);
        $this->citaModel = new Cita($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Dispensaciones';
        $fecha = trim($_GET['fecha'] ?? '') ?: date('Y-m-d');
        $busqueda = trim($_GET['busqueda'] ?? '');
        ['filas' => $dispensaciones, 'paginacion' => $paginacion] = $this->dispensacionModel->listar($fecha, $busqueda);
        require_once __DIR__ . '/../views/farmacia/dispensaciones/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Dispensar medicamento';

        $this->loteModel->actualizarEstados();
        $pacientes = $this->citaModel->listarPacientes();
        $medicamentos = $this->medicamentoModel->listarActivos();
        $lotes = $this->loteModel->listarDispensables();
        $recetas = $this->dispensacionModel->recetasPendientes();
        $tipos = Dispensacion::TIPOS;
        require_once __DIR__ . '/../views/farmacia/dispensaciones/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-dispensaciones');

        $datos = [
            'id_paciente'       => (int) ($_POST['id_paciente'] ?? 0),
            'id_medicamento'    => (int) ($_POST['id_medicamento'] ?? 0),
            'id_lote'           => (int) ($_POST['id_lote'] ?? 0),
            'id_detalle_receta' => (int) ($_POST['id_detalle_receta'] ?? 0) ?: null,
            'cantidad'          => (int) ($_POST['cantidad'] ?? 0),
            'tipo'              => $_POST['tipo'] ?? '',
            'observaciones'     => trim($_POST['observaciones'] ?? '') ?: null,
            'id_usuario'        => (int) $_SESSION['usuario']['id_usuario'],
        ];

        if ($datos['id_paciente'] <= 0 || $datos['id_medicamento'] <= 0 || $datos['id_lote'] <= 0
            || $datos['cantidad'] <= 0 || !in_array($datos['tipo'], Dispensacion::TIPOS, true)) {
            mensaje('Completa paciente, medicamento, lote, tipo y una cantidad mayor que cero.', 'error');
            redirigir('farmacia-dispensar');
        }

        // El stock se valida y descuenta dentro de la transacción del modelo
        try {
            $idDispensacion = $this->dispensacionModel->dispensar($datos);
            auditar('crear', 'farmacia/dispensaciones', $idDispensacion, $datos);
            mensaje('Medicamento dispensado. Stock actualizado.');
            redirigir('farmacia-dispensaciones');
        } catch (PDOException $e) {
            // Va primero: PDOException también es RuntimeException
            mensaje('No se pudo registrar la dispensación.', 'error');
        } catch (RuntimeException $e) {
            mensaje($e->getMessage(), 'error');
        }
        redirigir('farmacia-dispensar');
    }
}
