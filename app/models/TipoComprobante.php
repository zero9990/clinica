<?php
// Catálogo de tipos de comprobante (factura, boleta...)
class TipoComprobante
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        return Paginador::consulta($this->conexion, "SELECT * FROM tipos_comprobante ORDER BY codigo_sunat");
    }

    public function listarActivos(): array
    {
        return $this->conexion->query("SELECT * FROM tipos_comprobante WHERE estado = 1 ORDER BY codigo_sunat")->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM tipos_comprobante WHERE id_tipo_comprobante = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO tipos_comprobante (codigo_sunat, nombre, serie_prefijo, estado)
            VALUES (:codigo_sunat, :nombre, :serie_prefijo, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE tipos_comprobante SET
                codigo_sunat = :codigo_sunat, nombre = :nombre, serie_prefijo = :serie_prefijo, estado = :estado
            WHERE id_tipo_comprobante = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE tipos_comprobante SET estado = :estado WHERE id_tipo_comprobante = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
