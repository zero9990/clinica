<?php
class Cita
{
    // ----- Ciclo de vida de la cita -----
    // Programada/Confirmada → (llegada) En espera → (triaje o consulta) En atención → (finalizar) Atendida
    // Cancelada y No asistió son finales.

    // Estados en los que ya no se puede registrar la llegada
    public const ESTADOS_SIN_LLEGADA = ['En espera', 'En atención', 'Atendida', 'Cancelada', 'No asistió'];

    // Estados en los que aún se puede reprogramar o cambiar paciente/médico (el paciente no llegó)
    public const ESTADOS_EDITABLES = ['Programada', 'Confirmada'];

    // Estados en los que se puede hacer triaje o iniciar la consulta (el paciente ya llegó)
    public const ESTADOS_EN_CLINICA = ['En espera', 'En atención'];

    // Estados finales: la cita ya no admite triaje, consulta, recetas ni cobro
    public const ESTADOS_CERRADOS = ['Cancelada', 'No asistió'];

    // Cambios de estado permitidos a mano (botón "Estado"); los demás los hace el sistema.
    // "No asistió" solo antes de la llegada; si el paciente llegó y se retiró, se cancela
    // (siempre que no tenga consulta registrada: eso lo valida el controlador).
    public const TRANSICIONES_MANUALES = [
        'Programada'  => ['Confirmada', 'Cancelada', 'No asistió'],
        'Confirmada'  => ['Programada', 'Cancelada', 'No asistió'],
        'En espera'   => ['Cancelada'],
        'En atención' => ['Cancelada'],
    ];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Lista citas, con filtro opcional por paciente y fecha (paginado: ['filas', 'paginacion'])
    public function listar(string $busqueda = '', string $fecha = ''): array
    {
        $sql = "
            SELECT c.id_cita, c.fecha_cita, c.hora_inicio, c.hora_fin, c.motivo,
                   ec.nombre AS estado, ec.color,
                   CONCAT(p.apellido_paterno, ' ', p.nombres) AS paciente,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   es.nombre AS especialidad, s.nombre AS seguro
            FROM citas AS c
            INNER JOIN pacientes AS p ON c.id_paciente = p.id_paciente
            INNER JOIN medicos AS m ON c.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            INNER JOIN especialidades AS es ON c.id_especialidad = es.id_especialidad
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            LEFT JOIN paciente_seguros AS ps ON c.id_paciente_seguro = ps.id_paciente_seguro
            LEFT JOIN seguros_salud AS s ON ps.id_seguro = s.id_seguro
            WHERE 1 = 1
        ";
        $params = [];

        if ($busqueda !== '') {
            $sql .= " AND (p.numero_documento LIKE :b1 OR p.nombres LIKE :b2 OR p.apellido_paterno LIKE :b3)";
            $p = '%' . $busqueda . '%';
            $params += [':b1' => $p, ':b2' => $p, ':b3' => $p];
        }
        if ($fecha !== '') {
            $sql .= " AND c.fecha_cita = :fecha";
            $params[':fecha'] = $fecha;
        }

        $sql .= " ORDER BY c.fecha_cita DESC, c.hora_inicio DESC";
        return Paginador::consulta($this->conexion, $sql, $params);
    }

    // Citas entre dos fechas (calendario), con filtro opcional por doctor; sin paginar
    public function listarRango(string $desde, string $hasta, int $idMedico = 0): array
    {
        $sql = "
            SELECT c.id_cita, c.fecha_cita, c.hora_inicio, c.hora_fin, c.motivo,
                   ec.nombre AS estado, ec.color,
                   CONCAT(p.apellido_paterno, ' ', p.nombres) AS paciente,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico
            FROM citas AS c
            INNER JOIN pacientes AS p ON c.id_paciente = p.id_paciente
            INNER JOIN medicos AS m ON c.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            WHERE c.fecha_cita BETWEEN :desde AND :hasta
              AND (:med = 0 OR c.id_medico = :med2)
            ORDER BY c.fecha_cita, c.hora_inicio
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':desde' => $desde, ':hasta' => $hasta, ':med' => $idMedico, ':med2' => $idMedico]);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM citas WHERE id_cita = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO citas
                (id_paciente, id_paciente_seguro, id_medico, id_especialidad, id_estado_cita, id_usuario_registro,
                 fecha_cita, hora_inicio, hora_fin, motivo, observaciones)
            VALUES
                (:id_paciente, :id_paciente_seguro, :id_medico, :id_especialidad, :id_estado_cita, :id_usuario_registro,
                 :fecha_cita, :hora_inicio, :hora_fin, :motivo, :observaciones)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE citas SET
                id_paciente = :id_paciente, id_paciente_seguro = :id_paciente_seguro, id_medico = :id_medico,
                id_especialidad = :id_especialidad, id_estado_cita = :id_estado_cita,
                fecha_cita = :fecha_cita, hora_inicio = :hora_inicio, hora_fin = :hora_fin,
                motivo = :motivo, observaciones = :observaciones
            WHERE id_cita = :id_cita
        ";
        $d['id_cita'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $idEstado): bool
    {
        $sql = "UPDATE citas SET id_estado_cita = :estado WHERE id_cita = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $idEstado, ':id' => $id]);
    }

    // Indica si el doctor ya tiene una cita que se cruza con ese horario
    public function hayConflicto(int $idMedico, string $fecha, string $inicio, string $fin, int $excluirId = 0): bool
    {
        $sql = "
            SELECT COUNT(*) FROM citas
            WHERE id_medico = :medico AND fecha_cita = :fecha
              AND hora_inicio < :fin AND hora_fin > :inicio
              AND id_cita <> :excluir
              AND id_estado_cita NOT IN (
                  SELECT id_estado_cita FROM estados_cita WHERE nombre IN ('Cancelada', 'No asistió')
              )
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([
            ':medico' => $idMedico, ':fecha' => $fecha,
            ':fin' => $fin, ':inicio' => $inicio, ':excluir' => $excluirId
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Especialidad principal del doctor (0 si no tiene)
    public function especialidadPrincipal(int $idMedico): int
    {
        $sql = "SELECT id_especialidad FROM medico_especialidades WHERE id_medico = :id AND es_principal = 1 LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idMedico]);
        return (int) $stmt->fetchColumn();
    }

    // Datos para los selects del formulario
    public function listarPacientes(): array
    {
        $sql = "
            SELECT id_paciente, numero_documento, nombres, apellido_paterno, apellido_materno
            FROM pacientes WHERE estado = 1 ORDER BY apellido_paterno, nombres
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    public function listarEstados(): array
    {
        return $this->conexion->query("SELECT id_estado_cita, nombre, color FROM estados_cita ORDER BY id_estado_cita")->fetchAll();
    }

    // Id de un estado por su nombre (0 si no existe)
    public function idEstadoPorNombre(string $nombre): int
    {
        $stmt = $this->conexion->prepare("SELECT id_estado_cita FROM estados_cita WHERE nombre = :n LIMIT 1");
        $stmt->execute([':n' => $nombre]);
        return (int) $stmt->fetchColumn();
    }

    // Nombre de un estado por su id ('' si no existe)
    public function nombreDeEstado(int $idEstado): string
    {
        $stmt = $this->conexion->prepare("SELECT nombre FROM estados_cita WHERE id_estado_cita = :id");
        $stmt->execute([':id' => $idEstado]);
        return (string) $stmt->fetchColumn();
    }

    // Qué tiene registrado la cita en los pasos siguientes (para no dejar datos inconsistentes)
    public function vinculos(int $idCita): array
    {
        $sql = "
            SELECT
                (SELECT COUNT(*) FROM triaje WHERE id_cita = :c1) AS triaje,
                (SELECT COUNT(*) FROM consultas_medicas WHERE id_cita = :c2) AS consulta,
                (SELECT COUNT(*) FROM comprobantes_pago WHERE id_cita = :c3 AND estado = 'EMITIDO') AS comprobante
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':c1' => $idCita, ':c2' => $idCita, ':c3' => $idCita]);
        $r = $stmt->fetch();
        return [
            'triaje'      => (int) $r['triaje'] > 0,
            'consulta'    => (int) $r['consulta'] > 0,
            'comprobante' => (int) $r['comprobante'] > 0,
        ];
    }

    // Nombre del estado actual de una cita
    public function nombreEstado(int $idCita): string
    {
        $sql = "
            SELECT ec.nombre FROM citas AS c
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            WHERE c.id_cita = :id
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idCita]);
        return (string) $stmt->fetchColumn();
    }

    // Seguros activos de todos los pacientes (el formulario los filtra por paciente)
    public function listarSegurosPacientes(): array
    {
        $sql = "
            SELECT ps.id_paciente_seguro, ps.id_paciente, ps.numero_poliza, s.nombre
            FROM paciente_seguros AS ps
            INNER JOIN seguros_salud AS s ON ps.id_seguro = s.id_seguro
            WHERE ps.estado = 1
            ORDER BY s.nombre
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    // Indica si el seguro pertenece al paciente y está activo
    public function seguroDelPaciente(int $idPacienteSeguro, int $idPaciente): bool
    {
        $sql = "SELECT COUNT(*) FROM paciente_seguros WHERE id_paciente_seguro = :id AND id_paciente = :p AND estado = 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idPacienteSeguro, ':p' => $idPaciente]);
        return (int) $stmt->fetchColumn() > 0;
    }
}