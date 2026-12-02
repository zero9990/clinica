<?php
// Consultas paginadas reutilizables por todos los modelos (el cálculo de páginas está en helpers: datosPaginacion)
class Paginador
{
    /**
     * Ejecuta un SELECT paginado. $sql es la consulta completa del listado (con ORDER BY, sin LIMIT).
     * Devuelve ['filas' => registros de la página, 'paginacion' => datos para layouts/paginacion.php].
     */
    public static function consulta(PDO $conexion, string $sql, array $params = [], int $porPagina = POR_PAGINA): array
    {
        $stmt = $conexion->prepare("SELECT COUNT(*) FROM ($sql) AS conteo");
        $stmt->execute($params);
        $paginacion = datosPaginacion((int) $stmt->fetchColumn(), $porPagina);

        $stmt = $conexion->prepare($sql . " LIMIT " . (int) $porPagina . " OFFSET " . (int) $paginacion['offset']);
        $stmt->execute($params);

        return ['filas' => $stmt->fetchAll(), 'paginacion' => $paginacion];
    }
}
