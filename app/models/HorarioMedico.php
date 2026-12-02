<?php
// Horarios de atención de los médicos (bloques por día de la semana)
class HorarioMedico
{
    // Día de la semana (ISO, como date('N') de PHP): 1 = lunes ... 7 = domingo
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado con filtro opcional por médico (paginado: ['filas', 'paginacion'])
    public function listar(int $idMedico = 0): array
    {
        $sql = "
            SELECT h.*, CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico
            FROM horarios_medicos AS h
            INNER JOIN medicos AS m ON h.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            WHERE (:med = 0 OR h.id_medico = :med2)
            ORDER BY e.apellido_paterno, h.dia_semana, h.hora_inicio
        ";
        return Paginador::consulta($this->conexion, $sql, [':med' => $idMedico, ':med2' => $idMedico]);
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM horarios_medicos WHERE id_horario = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // Bloques activos de un médico en un día (para validar citas)
    public function delDia(int $idMedico, int $dia): array
    {
        $sql = "
            SELECT hora_inicio, hora_fin, duracion_cita_min, consultorio
            FROM horarios_medicos
            WHERE id_medico = :med AND dia_semana = :dia AND estado = 1
            ORDER BY hora_inicio
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':med' => $idMedico, ':dia' => $dia]);
        return $stmt->fetchAll();
    }

    // Todos los bloques activos (para el formulario de citas y el calendario); filtro opcional por médico
    public function listarActivos(int $idMedico = 0): array
    {
        $sql = "
            SELECT id_medico, dia_semana, hora_inicio, hora_fin, duracion_cita_min, consultorio
            FROM horarios_medicos
            WHERE estado = 1 AND (:med = 0 OR id_medico = :med2)
            ORDER BY id_medico, dia_semana, hora_inicio
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':med' => $idMedico, ':med2' => $idMedico]);
        return $stmt->fetchAll();
    }

    // Indica si el bloque se cruza con otro bloque activo del mismo médico y día
    public function haySolape(int $idMedico, int $dia, string $inicio, string $fin, int $excluirId = 0): bool
    {
        $sql = "
            SELECT COUNT(*) FROM horarios_medicos
            WHERE id_medico = :med AND dia_semana = :dia AND estado = 1
              AND hora_inicio < :fin AND hora_fin > :inicio
              AND id_horario <> :excluir
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':med' => $idMedico, ':dia' => $dia, ':fin' => $fin, ':inicio' => $inicio, ':excluir' => $excluirId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO horarios_medicos (id_medico, dia_semana, hora_inicio, hora_fin, duracion_cita_min, consultorio, estado)
            VALUES (:id_medico, :dia_semana, :hora_inicio, :hora_fin, :duracion_cita_min, :consultorio, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE horarios_medicos SET
                id_medico = :id_medico, dia_semana = :dia_semana, hora_inicio = :hora_inicio, hora_fin = :hora_fin,
                duracion_cita_min = :duracion_cita_min, consultorio = :consultorio, estado = :estado
            WHERE id_horario = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE horarios_medicos SET estado = :estado WHERE id_horario = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
