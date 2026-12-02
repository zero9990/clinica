<?php
// Habitaciones de cada área
class Habitacion
{
    public const TIPOS = ['INDIVIDUAL', 'DOBLE', 'MULTIPLE', 'AISLAMIENTO'];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Lista con área y cantidad de camas registradas (paginado: ['filas', 'paginacion'])
    public function listar(int $idArea = 0): array
    {
        $sql = "
            SELECT h.*, a.nombre AS area, COUNT(c.id_cama) AS camas
            FROM habitaciones AS h
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            LEFT JOIN camas AS c ON c.id_habitacion = h.id_habitacion
            WHERE (:area = 0 OR h.id_area = :area2)
            GROUP BY h.id_habitacion
            ORDER BY a.nombre, h.numero
        ";
        return Paginador::consulta($this->conexion, $sql, [':area' => $idArea, ':area2' => $idArea]);
    }

    // Para los selects (habitación activa de área activa)
    public function listarActivas(): array
    {
        $sql = "
            SELECT h.id_habitacion, h.numero, h.capacidad, a.nombre AS area
            FROM habitaciones AS h
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            WHERE h.estado = 1 AND a.estado = 1
            ORDER BY a.nombre, h.numero
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM habitaciones WHERE id_habitacion = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function contarCamas(int $id): int
    {
        $stmt = $this->conexion->prepare("SELECT COUNT(*) FROM camas WHERE id_habitacion = :id");
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO habitaciones (id_area, numero, tipo, capacidad, tarifa_dia, estado)
            VALUES (:id_area, :numero, :tipo, :capacidad, :tarifa_dia, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE habitaciones SET
                id_area = :id_area, numero = :numero, tipo = :tipo, capacidad = :capacidad,
                tarifa_dia = :tarifa_dia, estado = :estado
            WHERE id_habitacion = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE habitaciones SET estado = :estado WHERE id_habitacion = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
