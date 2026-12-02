<?php
class TriajeController extends Controller
{
    private Triaje $triajeModel;
    private Cita $citaModel;
    private array $roles = ['Administrador', 'Enfermería'];

    // Niveles de prioridad (valor del ENUM => texto y color)
    public const PRIORIDADES = [
        'I'   => ['Emergencia', 'danger'],
        'II'  => ['Muy urgente', 'warning'],
        'III' => ['Urgente', 'info'],
        'IV'  => ['Poco urgente', 'success'],
        'V'   => ['No urgente', 'secondary'],
    ];

    // Rangos válidos de cada signo vital: columna => [mínimo, máximo]
    private array $rangos = [
        'peso_kg'                 => [0.5, 500],
        'talla_cm'                => [30, 260],
        'temperatura_c'           => [30, 45],
        'presion_sistolica'       => [40, 300],
        'presion_diastolica'      => [20, 200],
        'frecuencia_cardiaca'     => [20, 250],
        'frecuencia_respiratoria' => [5, 80],
        'saturacion_o2'           => [50, 100],
    ];

    public function __construct(PDO $conexion)
    {
        $this->triajeModel = new Triaje($conexion);
        $this->citaModel = new Cita($conexion);
    }

    // Pacientes en espera (y ya triados) del día elegido
    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Triaje';
        $fecha = trim($_GET['fecha'] ?? '') ?: date('Y-m-d');
        ['filas' => $citas, 'paginacion' => $paginacion] = $this->triajeModel->listarPorFecha($fecha);

        // La vista solo pinta: prioridad [texto, color] y si el triaje ya está cerrado
        foreach ($citas as &$c) {
            $c['prioridad'] = self::PRIORIDADES[$c['nivel_prioridad'] ?? ''] ?? null;
            $c['cerrado'] = !in_array($c['estado'], Cita::ESTADOS_EN_CLINICA, true);
        }
        unset($c);
        require_once __DIR__ . '/../views/triaje/index.php';
    }

    // Formulario de signos vitales (nuevo o edición)
    public function registrar(): void
    {
        requerirRol($this->roles);
        $idCita = (int) ($_GET['id'] ?? 0);
        $cita = $idCita > 0 ? $this->triajeModel->datosCita($idCita) : null;
        $triaje = $cita ? $this->triajeModel->buscarPorCita($idCita) : null;

        $error = $this->validarCita($cita, (bool) $triaje);
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('triaje');
        }

        $titulo = $triaje ? 'Editar triaje' : 'Registrar triaje';
        $prioridades = self::PRIORIDADES;
        $campos = $this->camposVitales($triaje);
        require_once __DIR__ . '/../views/triaje/formulario.php';
    }

    // Etiqueta y paso de cada signo vital (el mínimo y máximo salen de $rangos)
    private array $etiquetas = [
        'peso_kg'                 => ['Peso (kg)', '0.01'],
        'talla_cm'                => ['Talla (cm)', '0.1'],
        'temperatura_c'           => ['Temperatura (°C)', '0.1'],
        'presion_sistolica'       => ['Presión sistólica (mmHg)', '1'],
        'presion_diastolica'      => ['Presión diastólica (mmHg)', '1'],
        'frecuencia_cardiaca'     => ['Frec. cardíaca (lpm)', '1'],
        'frecuencia_respiratoria' => ['Frec. respiratoria (rpm)', '1'],
        'saturacion_o2'           => ['Saturación O2 (%)', '1'],
    ];

    // Lista de campos del formulario en orden; el IMC va después de la talla y es de solo lectura
    private function camposVitales(?array $triaje): array
    {
        $campos = [];
        foreach ($this->rangos as $nombre => [$min, $max]) {
            [$etiqueta, $paso] = $this->etiquetas[$nombre];
            $campos[] = ['nombre' => $nombre, 'etiqueta' => $etiqueta, 'paso' => $paso,
                         'min' => $min, 'max' => $max, 'valor' => $triaje[$nombre] ?? '', 'calculado' => false];
            if ($nombre === 'talla_cm') {
                $campos[] = ['nombre' => 'imc', 'etiqueta' => 'IMC (calculado)', 'valor' => $triaje['imc'] ?? '', 'calculado' => true];
            }
        }
        return $campos;
    }

    // Crea o actualiza el triaje de la cita
    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('triaje');

        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $cita = $idCita > 0 ? $this->triajeModel->datosCita($idCita) : null;
        $triaje = $cita ? $this->triajeModel->buscarPorCita($idCita) : null;

        $error = $this->validarCita($cita, (bool) $triaje);
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('triaje');
        }

        // El triaje se registra a nombre del empleado del usuario en sesión
        $idEmpleado = $this->triajeModel->idEmpleadoDeUsuario((int) $_SESSION['usuario']['id_usuario']);
        if ($idEmpleado === 0) {
            mensaje('Tu usuario no está vinculado a un empleado activo. Pide al administrador que lo vincule.', 'error');
            redirigir('triaje');
        }

        $datos = $this->recogerDatos($idCita, $idEmpleado);
        $error = $this->validar($datos);
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('triaje-registrar&id=' . $idCita);
        }

        try {
            if ($triaje) {
                $this->triajeModel->actualizar((int) $triaje['id_triaje'], $datos);
                auditar('editar', 'triaje', (int) $triaje['id_triaje'], $datos);
            } else {
                $nuevoId = $this->triajeModel->crear($datos);
                auditar('crear', 'triaje', $nuevoId, $datos);
            }

            // Solo si se marcó y la cita sigue "En espera", pasa a "En atención" (nunca reabre una cita cerrada)
            $idAtencion = $this->citaModel->idEstadoPorNombre('En atención');
            if (!empty($_POST['pasar_atencion']) && $idAtencion > 0 && $cita['estado'] === 'En espera') {
                $this->citaModel->cambiarEstado($idCita, $idAtencion);
                auditar('estado', 'citas', $idCita, 'Enviada a consulta: En atención');
            }
            mensaje('Triaje guardado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo guardar el triaje.', 'error');
        }
        redirigir('triaje');
    }

    // El triaje (nuevo o edición) solo se hace mientras el paciente está en la clínica: "En espera" o "En atención"
    private function validarCita(?array $cita, bool $tieneTriaje): string
    {
        if (!$cita) {
            return 'Cita no encontrada.';
        }
        if (in_array($cita['estado'], Cita::ESTADOS_EN_CLINICA, true)) {
            return '';
        }
        return $tieneTriaje
            ? 'La cita está "' . $cita['estado'] . '": el triaje ya no se puede modificar.'
            : 'El paciente aún no registró su llegada (la cita está "' . $cita['estado'] . '").';
    }

    // Lee el formulario; el IMC se calcula aquí (peso kg / talla m²)
    private function recogerDatos(int $idCita, int $idEmpleado): array
    {
        $datos = [
            'id_cita'     => $idCita,
            'id_empleado' => $idEmpleado,
        ];
        foreach (array_keys($this->rangos) as $campo) {
            $valor = str_replace(',', '.', trim($_POST[$campo] ?? ''));
            $datos[$campo] = is_numeric($valor) ? (float) $valor : null;
        }

        $datos['imc'] = ($datos['peso_kg'] && $datos['talla_cm'])
            ? round($datos['peso_kg'] / (($datos['talla_cm'] / 100) ** 2), 2)
            : null;
        $datos['nivel_prioridad'] = trim($_POST['nivel_prioridad'] ?? '');
        $datos['observaciones'] = trim($_POST['observaciones'] ?? '') ?: null;
        return $datos;
    }

    // Devuelve el primer error encontrado ('' si todo está bien)
    private function validar(array $d): string
    {
        foreach ($this->rangos as $campo => [$min, $max]) {
            if ($d[$campo] === null || $d[$campo] < $min || $d[$campo] > $max) {
                $nombre = str_replace('_', ' ', $campo);
                return "El valor de $nombre debe estar entre $min y $max.";
            }
        }
        if ($d['presion_diastolica'] >= $d['presion_sistolica']) {
            return 'La presión diastólica debe ser menor que la sistólica.';
        }
        if (!isset(self::PRIORIDADES[$d['nivel_prioridad']])) {
            return 'Selecciona el nivel de prioridad.';
        }
        return '';
    }
}
