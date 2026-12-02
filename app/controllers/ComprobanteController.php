<?php
// Facturación: emitir, listar, imprimir y anular comprobantes; resumen de caja
class ComprobanteController extends Controller
{
    private Comprobante $comprobanteModel;
    private TipoComprobante $tipoModel;
    private MetodoPago $metodoModel;
    private Cita $citaModel;
    private array $roles = ['Administrador', 'Cajero'];

    public function __construct(PDO $conexion)
    {
        $this->comprobanteModel = new Comprobante($conexion);
        $this->tipoModel = new TipoComprobante($conexion);
        $this->metodoModel = new MetodoPago($conexion);
        $this->citaModel = new Cita($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Comprobantes';
        $desde = trim($_GET['desde'] ?? '') ?: date('Y-m-d');
        $hasta = trim($_GET['hasta'] ?? '') ?: $desde;
        $busqueda = trim($_GET['busqueda'] ?? '');
        $estado = in_array($_GET['estado'] ?? '', ['EMITIDO', 'ANULADO'], true) ? $_GET['estado'] : '';

        ['filas' => $comprobantes, 'paginacion' => $paginacion] = $this->comprobanteModel->listar($desde, $hasta, $busqueda, $estado);
        require_once __DIR__ . '/../views/facturacion/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Emitir comprobante';
        $tipos = $this->tipoModel->listarActivos();
        $metodos = $this->metodoModel->listarActivos();
        $pacientes = $this->citaModel->listarPacientes();
        $citas = $this->comprobanteModel->citasRecientes();
        $dispensaciones = $this->comprobanteModel->dispensacionesPorCobrar();
        $tiposItem = Comprobante::TIPOS_ITEM_MANUAL;
        require_once __DIR__ . '/../views/facturacion/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('facturacion');

        $items = $this->recogerItems();
        $cab = [
            'id_tipo_comprobante'  => (int) ($_POST['id_tipo_comprobante'] ?? 0),
            'id_paciente'          => (int) ($_POST['id_paciente'] ?? 0),
            'id_metodo_pago'       => (int) ($_POST['id_metodo_pago'] ?? 0),
            'id_usuario'           => (int) $_SESSION['usuario']['id_usuario'],
            'id_cita'              => (int) ($_POST['id_cita'] ?? 0) ?: null,
            'ruc_cliente'          => trim($_POST['ruc_cliente'] ?? '') ?: null,
            'razon_social_cliente' => trim($_POST['razon_social_cliente'] ?? '') ?: null,
            'referencia_pago'      => trim($_POST['referencia_pago'] ?? '') ?: null,
        ];

        // Medicamentos: solo desde dispensaciones de venta aún no cobradas (precio y cantidad de la BD)
        $idsDisp = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['dispensaciones'] ?? [])))));
        $itemsDisp = $this->itemsDeDispensaciones($idsDisp);

        $error = $this->validar($cab, $items, $itemsDisp, count($idsDisp));
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('facturacion-emitir');
        }
        $items = array_merge($items, $itemsDisp);

        // Totales calculados en el servidor (no se confía en lo enviado por el navegador)
        $totales = Comprobante::calcularTotales($items);
        $cab += [
            'subtotal'  => $totales['subtotal'],
            'igv'       => $totales['igv'],
            'descuento' => $totales['descuento'],
            'total'     => $totales['total'],
        ];

        try {
            $id = $this->comprobanteModel->emitir($cab, $totales['items']);
            auditar('crear', 'facturacion/comprobantes', $id, $cab + ['items' => count($totales['items'])]);
            mensaje('Comprobante emitido correctamente.');
            redirigir('facturacion-ver&id=' . $id);
        } catch (PDOException $e) {
            // Va primero: PDOException también es RuntimeException
            mensaje('No se pudo emitir el comprobante. Intenta nuevamente.', 'error');
        } catch (RuntimeException $e) {
            // La cita o una dispensación cambió mientras se llenaba el formulario (ya cobrada, cancelada...)
            mensaje($e->getMessage(), 'error');
        }
        redirigir('facturacion-emitir');
    }

    // Vista imprimible (sin menú)
    public function ver(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $comprobante = $id > 0 ? $this->comprobanteModel->buscarPorId($id) : null;

        if (!$comprobante) {
            mensaje('Comprobante no encontrado.', 'error');
            redirigir('facturacion');
        }

        $detalle = $this->comprobanteModel->detalle($id);
        $numero = Comprobante::numeroCompleto($comprobante['serie'], (int) $comprobante['numero']);
        $titulo = $comprobante['tipo'] . ' ' . $numero;
        // Tasa con la que se emitió (no la actual), calculada con los montos guardados
        $tasaIgv = (float) $comprobante['subtotal'] > 0
            ? round((float) $comprobante['igv'] / (float) $comprobante['subtotal'] * 100, 2) + 0
            : 0;
        require_once __DIR__ . '/../views/facturacion/imprimir.php';
    }

    public function anular(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0 && $this->comprobanteModel->anular($id)) {
            auditar('anular', 'facturacion/comprobantes', $id);
            mensaje('Comprobante anulado.');
        } else {
            mensaje('El comprobante no existe o ya estaba anulado.', 'error');
        }
        redirigir('facturacion');
    }

    // Resumen de caja del día
    public function caja(): void
    {
        requerirRol($this->roles);
        $titulo = 'Caja del día';
        $fecha = trim($_GET['fecha'] ?? '') ?: date('Y-m-d');

        $porMetodo = $this->comprobanteModel->resumenPorMetodo($fecha);
        $porTipo = $this->comprobanteModel->resumenPorTipo($fecha);
        $anulados = $this->comprobanteModel->resumenAnulados($fecha);
        $totalDia = array_sum(array_column($porMetodo, 'total'));
        require_once __DIR__ . '/../views/facturacion/caja.php';
    }

    // Arma los ítems a partir de los arreglos del formulario (ignora filas vacías)
    private function recogerItems(): array
    {
        $items = [];
        foreach ($_POST['descripcion'] ?? [] as $n => $descripcion) {
            $descripcion = trim($descripcion);
            if ($descripcion === '') {
                continue;
            }
            $items[] = [
                'tipo_item'       => $_POST['tipo_item'][$n] ?? '',
                'descripcion'     => $descripcion,
                'cantidad'        => round((float) ($_POST['cantidad'][$n] ?? 0), 2),
                'precio_unitario' => round((float) ($_POST['precio_unitario'][$n] ?? 0), 2),
                'descuento'       => round((float) ($_POST['descuento'][$n] ?? 0), 2),
            ];
        }
        return $items;
    }

    // Ítems de medicamento a partir de dispensaciones pendientes de cobro (los datos salen de la BD)
    private function itemsDeDispensaciones(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $items = [];
        foreach ($this->comprobanteModel->dispensacionesPorCobrar($ids) as $d) {
            $items[] = [
                'tipo_item'       => 'MEDICAMENTO',
                'id_dispensacion' => (int) $d['id_dispensacion'],
                'id_paciente'     => (int) $d['id_paciente'],
                'descripcion'     => trim($d['nombre_comercial'] . ' ' . $d['concentracion']) . ' (lote ' . $d['numero_lote'] . ')',
                'cantidad'        => (float) $d['cantidad'],
                'precio_unitario' => (float) $d['precio_unitario'],
                'descuento'       => 0.0,
            ];
        }
        return $items;
    }

    // Devuelve el primer error ('' si todo está bien)
    private function validar(array $c, array $items, array $itemsDisp = [], int $dispPedidas = 0): string
    {
        $tipo = $c['id_tipo_comprobante'] > 0 ? $this->tipoModel->buscarPorId($c['id_tipo_comprobante']) : null;
        $metodo = $c['id_metodo_pago'] > 0 ? $this->metodoModel->buscarPorId($c['id_metodo_pago']) : null;

        if (!$tipo || !$tipo['estado']) {
            return 'Elige un tipo de comprobante válido.';
        }
        if ($c['id_paciente'] <= 0) {
            return 'Elige el paciente.';
        }
        if (!$metodo || !$metodo['estado']) {
            return 'Elige un método de pago válido.';
        }
        if ($metodo['requiere_referencia'] && $c['referencia_pago'] === null) {
            return 'El método ' . $metodo['nombre'] . ' requiere número de referencia.';
        }
        // Ciclo de vida: la cita es del paciente, no está cancelada / no asistió y no fue cobrada antes
        if ($c['id_cita']) {
            $errorCita = $this->comprobanteModel->errorCita($c['id_cita'], $c['id_paciente']);
            if ($errorCita !== '') {
                return $errorCita;
            }
        }
        // Dispensaciones: todas deben existir, estar pendientes de cobro y ser del paciente
        if (count($itemsDisp) !== $dispPedidas) {
            return 'Alguna dispensación elegida ya fue cobrada o no existe. Vuelve a cargar el formulario.';
        }
        foreach ($itemsDisp as $d) {
            if ($d['id_paciente'] !== $c['id_paciente']) {
                return 'Las dispensaciones elegidas deben ser del mismo paciente del comprobante.';
            }
        }
        if ($tipo['codigo_sunat'] === Comprobante::CODIGO_FACTURA
            && (!preg_match('/^\d{11}$/', (string) $c['ruc_cliente']) || $c['razon_social_cliente'] === null)) {
            return 'La factura exige RUC (11 dígitos) y razón social.';
        }
        if ($c['ruc_cliente'] !== null && !preg_match('/^\d{11}$/', $c['ruc_cliente'])) {
            return 'El RUC debe tener 11 dígitos.';
        }
        if (!$items && !$itemsDisp) {
            return 'Agrega al menos un ítem o elige una dispensación por cobrar.';
        }
        foreach ($items as $n => $i) {
            $fila = $n + 1;
            if (!in_array($i['tipo_item'], Comprobante::TIPOS_ITEM_MANUAL, true)) {
                return "Ítem $fila: tipo no válido. Los medicamentos se cobran eligiendo sus dispensaciones.";
            }
            if ($i['cantidad'] <= 0 || $i['precio_unitario'] < 0 || $i['descuento'] < 0) {
                return "Ítem $fila: cantidad mayor que cero; precio y descuento no negativos.";
            }
            if ($i['descuento'] > $i['cantidad'] * $i['precio_unitario']) {
                return "Ítem $fila: el descuento supera el importe.";
            }
        }
        if (Comprobante::calcularTotales(array_merge($items, $itemsDisp))['total'] <= 0) {
            return 'El total del comprobante debe ser mayor que cero.';
        }
        return '';
    }
}
