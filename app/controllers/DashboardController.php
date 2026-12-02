<?php
// Panel de inicio: indicadores y citas del día (los datos vienen del modelo Dashboard)
class DashboardController extends Controller
{
    private Dashboard $dashboardModel;

    public function __construct(PDO $conexion)
    {
        $this->dashboardModel = new Dashboard($conexion);
    }

    public function index(): void
    {
        if (!estaLogueado()) {
            redirigir('login');
        }

        $titulo = 'Inicio';
        $total = $this->dashboardModel->totales();
        $citasHoy = $this->dashboardModel->citasDeHoy();

        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
