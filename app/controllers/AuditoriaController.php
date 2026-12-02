<?php
// Pantalla de auditoría (solo administrador)
class AuditoriaController extends Controller
{
    private const POR_PAGINA = 25;

    private Auditoria $auditoriaModel;

    public function __construct(PDO $conexion)
    {
        $this->auditoriaModel = new Auditoria($conexion);
    }

    public function index(): void
    {
        requerirRol(['Administrador']);
        $titulo = 'Auditoría';

        // Filtros (las fechas solo se aceptan con formato válido)
        $filtros = [
            'usuario' => (int) ($_GET['usuario'] ?? 0),
            'modulo'  => trim($_GET['modulo'] ?? ''),
            'accion'  => trim($_GET['accion'] ?? ''),
            'desde'   => $this->fechaValida($_GET['desde'] ?? ''),
            'hasta'   => $this->fechaValida($_GET['hasta'] ?? ''),
        ];

        ['filas' => $registros, 'paginacion' => $paginacion] = $this->auditoriaModel->listar($filtros, self::POR_PAGINA);
        $total = $paginacion['total'];
        $usuarios = $this->auditoriaModel->listarUsuarios();
        $modulos = $this->auditoriaModel->listarModulos();
        $acciones = $this->auditoriaModel->listarAcciones();
        require_once __DIR__ . '/../views/auditoria/index.php';
    }

    private function fechaValida(string $valor): string
    {
        $fecha = DateTime::createFromFormat('Y-m-d', trim($valor));
        return $fecha && $fecha->format('Y-m-d') === trim($valor) ? trim($valor) : '';
    }
}
