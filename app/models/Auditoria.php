<?php
// Registro de auditoría: inserción (registrar) y consulta con filtros (listar)
class Auditoria
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    /**
     * Guarda una acción. $detalle: texto o arreglo (se guarda en JSON, sin contraseñas ni token).
     * $idUsuario: si es null, el usuario en sesión.
     */
    public function registrar(string $accion, string $modulo, ?int $idRegistro, $detalle, ?int $idUsuario): void
    {
        if (is_array($detalle)) {
            $limpio = [];
            foreach ($detalle as $clave => $valor) {
                if (!preg_match('/password|csrf/i', (string) $clave)) {
                    $limpio[ltrim((string) $clave, ':')] = $valor;   // ':id' (parámetro PDO) → 'id'
                }
            }
            $detalle = json_encode($limpio, JSON_UNESCAPED_UNICODE);
        }
        $sql = "
            INSERT INTO auditoria (id_usuario, accion, modulo, id_registro, detalle, ip)
            VALUES (:usuario, :accion, :modulo, :registro, :detalle, :ip)
        ";
        $this->conexion->prepare($sql)->execute([
            ':usuario'  => $idUsuario ?? ($_SESSION['usuario']['id_usuario'] ?? null),
            ':accion'   => $accion,
            ':modulo'   => $modulo,
            ':registro' => $idRegistro ?: null,
            ':detalle'  => $detalle === '' ? null : $detalle,
            ':ip'       => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    // Arma el WHERE según los filtros recibidos (usuario, módulo, acción, rango de fechas)
    private function filtrar(array $f, array &$params): string
    {
        $where = " WHERE 1 = 1";
        if ($f['usuario'] > 0) {
            $where .= " AND a.id_usuario = :usuario";
            $params[':usuario'] = $f['usuario'];
        }
        if ($f['modulo'] !== '') {
            $where .= " AND a.modulo = :modulo";
            $params[':modulo'] = $f['modulo'];
        }
        if ($f['accion'] !== '') {
            $where .= " AND a.accion = :accion";
            $params[':accion'] = $f['accion'];
        }
        if ($f['desde'] !== '') {
            $where .= " AND a.fecha >= :desde";
            $params[':desde'] = $f['desde'] . ' 00:00:00';
        }
        if ($f['hasta'] !== '') {
            $where .= " AND a.fecha <= :hasta";
            $params[':hasta'] = $f['hasta'] . ' 23:59:59';
        }
        return $where;
    }

    // Registros filtrados, los más recientes primero (paginado: ['filas', 'paginacion'])
    public function listar(array $filtros, int $porPagina = POR_PAGINA): array
    {
        $params = [];
        $sql = "
            SELECT a.*, u.username, CONCAT(u.nombres, ' ', u.apellidos) AS usuario
            FROM auditoria AS a
            LEFT JOIN usuarios AS u ON a.id_usuario = u.id_usuario
        " . $this->filtrar($filtros, $params) . "
            ORDER BY a.fecha DESC, a.id_auditoria DESC
        ";
        return Paginador::consulta($this->conexion, $sql, $params, $porPagina);
    }

    // Valores para los filtros
    public function listarUsuarios(): array
    {
        return $this->conexion->query("SELECT id_usuario, username, nombres, apellidos FROM usuarios ORDER BY username")->fetchAll();
    }

    public function listarModulos(): array
    {
        return $this->conexion->query("SELECT DISTINCT modulo FROM auditoria ORDER BY modulo")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listarAcciones(): array
    {
        return $this->conexion->query("SELECT DISTINCT accion FROM auditoria ORDER BY accion")->fetchAll(PDO::FETCH_COLUMN);
    }
}
