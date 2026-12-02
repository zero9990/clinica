<?php
// Catálogo de seguros de salud
class Seguro
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        return Paginador::consulta($this->conexion, "SELECT * FROM seguros_salud ORDER BY nombre");
    }

    public function listarActivos(): array
    {
        return $this->conexion->query("SELECT id_seguro, nombre FROM seguros_salud WHERE estado = 1 ORDER BY nombre")->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM seguros_salud WHERE id_seguro = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO seguros_salud (nombre, ruc, tipo, telefono, email, cobertura_porcentaje, estado)
            VALUES (:nombre, :ruc, :tipo, :telefono, :email, :cobertura, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE seguros_salud SET
                nombre = :nombre, ruc = :ruc, tipo = :tipo, telefono = :telefono,
                email = :email, cobertura_porcentaje = :cobertura, estado = :estado
            WHERE id_seguro = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE seguros_salud SET estado = :estado WHERE id_seguro = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}