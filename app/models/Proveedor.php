<?php
// Proveedores de medicamentos e insumos
class Proveedor
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        return Paginador::consulta($this->conexion, "SELECT * FROM proveedores ORDER BY razon_social");
    }

    public function listarActivos(): array
    {
        return $this->conexion->query("SELECT id_proveedor, razon_social FROM proveedores WHERE estado = 1 ORDER BY razon_social")->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM proveedores WHERE id_proveedor = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO proveedores (ruc, razon_social, contacto, telefono, email, direccion, estado)
            VALUES (:ruc, :razon_social, :contacto, :telefono, :email, :direccion, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE proveedores SET
                ruc = :ruc, razon_social = :razon_social, contacto = :contacto, telefono = :telefono,
                email = :email, direccion = :direccion, estado = :estado
            WHERE id_proveedor = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE proveedores SET estado = :estado WHERE id_proveedor = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
