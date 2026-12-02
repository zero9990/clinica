<?php
// Catálogo de diagnósticos CIE-10
class Diagnostico
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Catálogo con búsqueda por código o descripción (paginado: ['filas', 'paginacion'])
    public function listar(string $busqueda = ''): array
    {
        $sql = "SELECT * FROM diagnosticos WHERE 1 = 1";
        $params = [];

        if ($busqueda !== '') {
            $sql .= " AND (codigo_cie10 LIKE :codigo OR descripcion LIKE :desc)";
            $params = [':codigo' => $busqueda . '%', ':desc' => '%' . $busqueda . '%'];
        }

        $sql .= " ORDER BY codigo_cie10";
        return Paginador::consulta($this->conexion, $sql, $params);
    }

    // Búsqueda rápida de activos (para el buscador de la consulta)
    public function buscarActivos(string $texto, int $limite = 15): array
    {
        $sql = "
            SELECT id_diagnostico, codigo_cie10, descripcion FROM diagnosticos
            WHERE estado = 1 AND (codigo_cie10 LIKE :codigo OR descripcion LIKE :desc)
            ORDER BY codigo_cie10 LIMIT " . (int) $limite;
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':codigo' => $texto . '%', ':desc' => '%' . $texto . '%']);
        return $stmt->fetchAll();
    }

    // Formato del autocompletado genérico: [{id, texto}] (mínimo 2 caracteres)
    public function buscarParaAutocompletar(string $texto): array
    {
        if (mb_strlen($texto) < 2) {
            return [];
        }
        return array_map(
            fn($d) => ['id' => (int) $d['id_diagnostico'], 'texto' => $d['codigo_cie10'] . ' - ' . $d['descripcion']],
            $this->buscarActivos($texto)
        );
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM diagnosticos WHERE id_diagnostico = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO diagnosticos (codigo_cie10, descripcion, capitulo, estado)
            VALUES (:codigo_cie10, :descripcion, :capitulo, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE diagnosticos SET
                codigo_cie10 = :codigo_cie10, descripcion = :descripcion, capitulo = :capitulo, estado = :estado
            WHERE id_diagnostico = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE diagnosticos SET estado = :estado WHERE id_diagnostico = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
