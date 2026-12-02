<?php
// Ficha del paciente: seguros y contactos de emergencia
class PacienteDetalleController extends Controller
{
    private PacienteDetalle $detalleModel;
    private Seguro $seguroModel;
    private array $roles = ['Administrador', 'Recepción', 'Médico', 'Enfermería'];

    public function __construct(PDO $conexion)
    {
        $this->detalleModel = new PacienteDetalle($conexion);
        $this->seguroModel = new Seguro($conexion);
    }

    public function ver(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $paciente = $id > 0 ? $this->detalleModel->obtenerPaciente($id) : null;

        if (!$paciente) {
            mensaje('Paciente no encontrado.', 'error');
            redirigir('pacientes');
        }

        $titulo = 'Ficha del paciente';
        $segurosPaciente = $this->detalleModel->listarSeguros($id);
        $contactos = $this->detalleModel->listarContactos($id);
        $segurosDisponibles = $this->seguroModel->listarActivos();
        require_once __DIR__ . '/../views/pacientes/ficha.php';
    }

    public function agregarSeguro(): void
    {
        requerirRol($this->roles);
        $this->soloPost('pacientes');
        $id = (int) ($_POST['id_paciente'] ?? 0);

        $datos = [
            ':id_paciente'   => $id,
            ':id_seguro'     => (int) ($_POST['id_seguro'] ?? 0),
            ':numero_poliza' => trim($_POST['numero_poliza'] ?? ''),
            ':titular'       => trim($_POST['titular'] ?? '') ?: null,
            ':fecha_inicio'  => trim($_POST['fecha_inicio'] ?? ''),
            ':fecha_fin'     => trim($_POST['fecha_fin'] ?? '') ?: null
        ];

        $fechasOk = $datos[':fecha_fin'] === null || $datos[':fecha_fin'] >= $datos[':fecha_inicio'];

        if ($id <= 0 || $datos[':id_seguro'] <= 0 || $datos[':numero_poliza'] === '' || $datos[':fecha_inicio'] === '' || !$fechasOk) {
            mensaje('Revisa los datos del seguro (la fecha fin no puede ser menor que la de inicio).', 'error');
        } else {
            try {
                $nuevoId = $this->detalleModel->agregarSeguro($datos);
                auditar('crear', 'pacientes/seguros', $nuevoId, $datos);
                mensaje('Seguro agregado al paciente.');
            } catch (PDOException $e) {
                mensaje('No se pudo agregar. Esa póliza ya está registrada.', 'error');
            }
        }
        redirigir('paciente-ficha&id=' . $id);
    }

    public function quitarSeguro(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $idSeguro = (int) ($_POST['seguro'] ?? 0);

        if ($id > 0 && $idSeguro > 0) {
            $this->detalleModel->quitarSeguro($idSeguro, $id);
            auditar('eliminar', 'pacientes/seguros', $idSeguro, ['id_paciente' => $id]);
            mensaje('Seguro quitado del paciente.');
        }
        redirigir('paciente-ficha&id=' . $id);
    }

    public function agregarContacto(): void
    {
        requerirRol($this->roles);
        $this->soloPost('pacientes');
        $id = (int) ($_POST['id_paciente'] ?? 0);

        $datos = [
            ':id_paciente'     => $id,
            ':nombre_completo' => trim($_POST['nombre_completo'] ?? ''),
            ':parentesco'      => trim($_POST['parentesco'] ?? ''),
            ':telefono'        => trim($_POST['telefono'] ?? '')
        ];

        if ($id <= 0 || $datos[':nombre_completo'] === '' || $datos[':parentesco'] === '' || $datos[':telefono'] === '') {
            mensaje('Completa nombre, parentesco y teléfono del contacto.', 'error');
        } else {
            $nuevoId = $this->detalleModel->agregarContacto($datos);
            auditar('crear', 'pacientes/contactos', $nuevoId, $datos);
            mensaje('Contacto agregado.');
        }
        redirigir('paciente-ficha&id=' . $id);
    }

    public function quitarContacto(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $idContacto = (int) ($_POST['contacto'] ?? 0);

        if ($id > 0 && $idContacto > 0) {
            $this->detalleModel->quitarContacto($idContacto, $id);
            auditar('eliminar', 'pacientes/contactos', $idContacto, ['id_paciente' => $id]);
            mensaje('Contacto eliminado.');
        }
        redirigir('paciente-ficha&id=' . $id);
    }
}