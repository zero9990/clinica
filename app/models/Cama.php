<?php
// Camas: estado y mapa por área
class Cama
{
    // Estado => [texto, color Bootstrap, icono]
    public const ESTADOS = [
        'DISPONIBLE'    => ['Disponible', 'success', 'bi-check-circle'],
        'OCUPADA'       => ['Ocupada', 'danger', 'bi-person-fill'],
        'LIMPIEZA'      => ['Limpieza', 'info', 'bi-droplet'],
        'MANTENIMIENTO' => ['Mantenimiento', 'secondary', 'bi-tools'],
        'RESERVADA'     => ['Reservada', 'warning', 'bi-bookmark'],
    ];

    // Estados que se pueden poner a mano (OCUPADA solo por ingreso)
    public const ESTADOS_MANUALES = ['DISPONIBLE', 'LIMPIEZA', 'MANTENIMIENTO', 'RESERVADA'];

    // Estados desde los que se puede ingresar un paciente
    public const ESTADOS_INGRESO = ['DISPONIBLE', 'RESERVADA'];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(int $idHabitacion = 0): array
    {
        $sql = "
            SELECT c.*, h.numero AS habitacion, a.nombre AS area
            FROM camas AS c
            INNER JOIN habitaciones AS h ON c.id_habitacion = h.id_habitacion
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            WHERE (:hab = 0 OR c.id_habitacion = :hab2)
            ORDER BY a.nombre, h.numero, c.codigo
        ";
        return Paginador::consulta($this->conexion, $sql, [':hab' => $idHabitacion, ':hab2' => $idHabitacion]);
    }

    // Todas las camas de áreas y habitaciones activas, con el paciente internado (si hay)
    public function mapa(): array
    {
        $sql = "
            SELECT a.id_area, a.nombre AS area, a.piso,
                   h.id_habitacion, h.numero AS habitacion, h.tipo,
                   c.id_cama, c.codigo, c.estado,
                   i.id_ingreso, i.fecha_ingreso,
                   CONCAT(p.apellido_paterno, ' ', p.nombres) AS paciente
            FROM camas AS c
            INNER JOIN habitaciones AS h ON c.id_habitacion = h.id_habitacion
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            LEFT JOIN ingresos_hospitalizacion AS i ON i.id_cama = c.id_cama AND i.estado = 'INTERNADO'
            LEFT JOIN pacientes AS p ON i.id_paciente = p.id_paciente
            WHERE a.estado = 1 AND h.estado = 1
            ORDER BY a.nombre, h.numero, c.codigo
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    // Camas donde se puede ingresar un paciente
    public function listarParaIngreso(): array
    {
        $sql = "
            SELECT c.id_cama, c.codigo, c.estado, h.numero AS habitacion, a.nombre AS area
            FROM camas AS c
            INNER JOIN habitaciones AS h ON c.id_habitacion = h.id_habitacion
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            WHERE c.estado IN ('DISPONIBLE', 'RESERVADA') AND h.estado = 1 AND a.estado = 1
            ORDER BY a.nombre, h.numero, c.codigo
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM camas WHERE id_cama = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "INSERT INTO camas (id_habitacion, codigo, estado) VALUES (:id_habitacion, :codigo, :estado)";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    // Una cama ocupada no cambia de habitación
    public function actualizar(int $id, array $d): bool
    {
        $sql = "UPDATE camas SET id_habitacion = :id_habitacion, codigo = :codigo WHERE id_cama = :id AND estado <> 'OCUPADA'";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id_habitacion' => $d['id_habitacion'], ':codigo' => $d['codigo'], ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // Cambio manual de estado; nunca toca una cama ocupada
    public function cambiarEstado(int $id, string $estado): bool
    {
        $stmt = $this->conexion->prepare("UPDATE camas SET estado = :estado WHERE id_cama = :id AND estado <> 'OCUPADA'");
        $stmt->execute([':estado' => $estado, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // Solo si nunca tuvo ingresos (si tiene historial falla por la clave foránea)
    public function eliminar(int $id): bool
    {
        return $this->conexion->prepare("DELETE FROM camas WHERE id_cama = :id AND estado <> 'OCUPADA'")->execute([':id' => $id]);
    }
}
