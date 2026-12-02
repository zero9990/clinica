<?php
// Áreas de hospitalización (pisos, pabellones, UCI...)
class AreaHospitalizacion
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        $sql = "
            SELECT a.*, COUNT(h.id_habitacion) AS habitaciones
            FROM areas_hospitalizacion AS a
            LEFT JOIN habitaciones AS h ON h.id_area = a.id_area
            GROUP BY a.id_area
            ORDER BY a.nombre
        ";
        return Paginador::consulta($this->conexion, $sql);
    }

    public function listarActivas(): array
    {
        return $this->conexion->query("SELECT id_area, nombre FROM areas_hospitalizacion WHERE estado = 1 ORDER BY nombre")->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM areas_hospitalizacion WHERE id_area = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "INSERT INTO areas_hospitalizacion (nombre, piso, descripcion, estado) VALUES (:nombre, :piso, :descripcion, :estado)";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "UPDATE areas_hospitalizacion SET nombre = :nombre, piso = :piso, descripcion = :descripcion, estado = :estado WHERE id_area = :id";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE areas_hospitalizacion SET estado = :estado WHERE id_area = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
