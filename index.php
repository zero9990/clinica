<?php
// Si el servidor apunta a la raíz del proyecto (ej. XAMPP: /clinica/), envía a la carpeta pública.
// En el hosting lo recomendado es configurar /public como carpeta raíz del sitio (ver README.md).
header('Location: public/');
exit;
