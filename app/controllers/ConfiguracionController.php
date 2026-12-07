<?php
// Datos de la clínica y módulos activos (solo administrador)
class ConfiguracionController extends Controller
{
    private Configuracion $configModel;

    public function __construct(PDO $conexion)
    {
        $this->configModel = new Configuracion($conexion);
    }

    public function index(): void
    {
        requerirRol(['Administrador']);
        $titulo = 'Configuración';
        $config = $this->configModel->obtener();
        $listaModulos = $this->configModel->listarModulos();
        require_once __DIR__ . '/../views/configuracion/index.php';
    }

    public function guardar(): void
    {
        requerirRol(['Administrador']);

        $this->soloPost('configuracion');

        $datos = [
            'nombre_clinica' => trim($_POST['nombre_clinica'] ?? ''),
            'ruc'            => trim($_POST['ruc'] ?? '') ?: null,
            'direccion'      => trim($_POST['direccion'] ?? '') ?: null,
            'telefono'       => trim($_POST['telefono'] ?? '') ?: null,
            'email'          => trim($_POST['email'] ?? '') ?: null,
            'color_primario' => trim($_POST['color_primario'] ?? ''),
            'logo'           => null,
            // Facturación
            'moneda'               => trim($_POST['moneda'] ?? ''),
            'igv_porcentaje'       => str_replace(',', '.', trim($_POST['igv_porcentaje'] ?? '')),
            'precios_incluyen_igv' => isset($_POST['precios_incluyen_igv']) ? 1 : 0,
            'serie_factura'        => strtoupper(trim($_POST['serie_factura'] ?? '')),
            'serie_boleta'         => strtoupper(trim($_POST['serie_boleta'] ?? ''))
        ];

        // Marca que el formulario se envió (para recordar módulos desmarcados si hay error)
        $_POST['modulos'] = $_POST['modulos'] ?? [];

        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'configuracion');
        }
        $datos['igv_porcentaje'] = round((float) $datos['igv_porcentaje'], 2);

        // Subida del logo (opcional)
        if (!empty($_FILES['logo']['name'])) {
            $logo = $this->subirLogo($_FILES['logo']);
            if ($logo === null) {
                volverConError('El logo no es válido: usa una imagen JPG, PNG, WEBP o GIF de máximo 2 MB.', 'configuracion');
            }
            $datos['logo'] = $logo;
        }

        try {
            $this->configModel->actualizar($datos);
            $this->configModel->actualizarModulos($_POST['modulos']);
            auditar('editar', 'configuracion', 1, $datos + ['modulos_activos' => $_POST['modulos']]);
            mensaje('Configuración guardada correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, [], 'No se pudo guardar la configuración.'), 'configuracion');
        }
        redirigir('configuracion');
    }

    // Devuelve el primer error ('' si todo está bien)
    private function validar(array $d): string
    {
        if ($d['nombre_clinica'] === '' || !preg_match('/^#[0-9a-fA-F]{6}$/', $d['color_primario'])) {
            return 'El nombre y un color válido son obligatorios.';
        }
                // A2: el texto del encabezado y del menú es blanco; el color debe contrastar al menos 4,5:1
        $contraste = contrasteConBlanco($d['color_primario']);
        if ($contraste < 4.5) {
            return 'El color principal tiene poco contraste con el texto blanco (' . number_format($contraste, 2, ',', '') . ':1). '
                 . 'Elige un tono más oscuro: se necesita al menos 4,5:1 (por ejemplo #0a58ca).';
        }
        if ($d['ruc'] !== null && !preg_match('/^\d{11}$/', $d['ruc'])) {
            return 'El RUC debe tener 11 dígitos (aparece en comprobantes y recetas).';
        }
        if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El email no es válido.';
        }
        if ($d['moneda'] === '' || mb_strlen($d['moneda']) > 5) {
            return 'Indica el símbolo de moneda (máximo 5 caracteres, ej. S/, $, US$).';
        }
        if (!is_numeric($d['igv_porcentaje']) || $d['igv_porcentaje'] < 0 || $d['igv_porcentaje'] > 100) {
            return 'El IGV debe ser un porcentaje entre 0 y 100.';
        }
        // Serie de 4 caracteres: letra + 3 letras/dígitos (F001, B001, FA01)
        foreach (['serie_factura' => 'factura', 'serie_boleta' => 'boleta'] as $campo => $nombre) {
            if (!preg_match('/^[A-Z][A-Z0-9]{3}$/', $d[$campo])) {
                return "La serie de $nombre debe tener 4 caracteres: una letra y 3 letras o dígitos (ej. F001).";
            }
        }
        if ($d['serie_factura'] === $d['serie_boleta']) {
            return 'Las series de factura y boleta deben ser distintas.';
        }
        return '';
    }

    // Guarda el logo en public/images/logos y devuelve el nombre del archivo
    private function subirLogo(array $archivo): ?string
    {
        if ($archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > 2 * 1024 * 1024) {
            return null;
        }

        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) || !getimagesize($archivo['tmp_name'])) {
            return null;
        }

        $carpeta = __DIR__ . '/../../public/images/logos/';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        $nombre = 'logo_' . time() . '.' . $ext;
        return move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre) ? $nombre : null;
    }
}