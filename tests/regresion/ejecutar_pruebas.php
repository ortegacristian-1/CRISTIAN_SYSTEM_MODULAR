<?php
/**
 * Pruebas de regresión estáticas para BUG-001 a BUG-020.
 *
 * No modifica datos ni ejecuta operaciones en la base de datos.
 * Comprueba que el código de los controladores conserve las validaciones
 * que corresponden a los defectos registrados en la plantilla QA.
 *
 * Ejecución desde la carpeta raíz del proyecto:
 *   php tests/regresion/ejecutar_pruebas.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$actionsPath = $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR . 'actions.php';

if (!is_file($actionsPath)) {
    fwrite(STDERR, "ERROR: No se encontró app/controllers/actions.php\n");
    exit(2);
}

$source = file_get_contents($actionsPath);
if ($source === false) {
    fwrite(STDERR, "ERROR: No se pudo leer actions.php\n");
    exit(2);
}

$tests = [
    'BUG-001 - Rechaza precio de compra negativo' =>
        "if (\$cost < 0 || \$stock < 0 || \$minStock < 0)",
    'BUG-002 - Rechaza precio de venta cero o negativo' =>
        'if ($price <= 0)',
    'BUG-003 - Exige stock entero no negativo' =>
        "'/^\\d+\$/'",
    'BUG-004 - Valida documento del cliente con dígitos y longitud' =>
        "'/^[0-9]{5,20}\$/'",
    'BUG-005 - Valida formato y dominio .com del correo del cliente' =>
        'FILTER_VALIDATE_EMAIL',
    'BUG-006 - Comprueba documento de cliente duplicado' =>
        'SELECT id FROM customers WHERE document=? AND id<>? LIMIT 1',
    'BUG-007 - Valida teléfono del cliente entre 7 y 15 dígitos' =>
        "'/^[0-9]{7,15}\$/'",
    'BUG-008 - Rechaza nombres con números o caracteres no permitidos' =>
        'if (!valid_name($data[\'name\']))',
    'BUG-009 - Exige nombre del proveedor' =>
        "if (\$data['name'] === '')",
    'BUG-010 - Valida teléfono del proveedor' =>
        "preg_match('/^[0-9]{7,15}\$/',\$data['phone'])",
    'BUG-011 - Valida correo del proveedor cuando se proporciona' =>
        "filter_var(\$data['email'],FILTER_VALIDATE_EMAIL)",
    'BUG-012 - Exige nombre y evita categorías duplicadas' =>
        'SELECT id FROM categories WHERE name=? AND id<>? LIMIT 1',
    'BUG-013 - Exige nombre completo del usuario' =>
        "if(\$name===''||mb_strlen(\$name)>150)",
    'BUG-014 - Exige username válido y único' =>
        'SELECT id FROM users WHERE username=? AND id<>? LIMIT 1',
    'BUG-015 - Exige contraseña de al menos 8 caracteres' =>
        'strlen($password)<8',
    'BUG-016 - Exige cantidades enteras y al menos un producto en venta' =>
        'Agrega al menos un producto con cantidad mayor que cero.',
    'BUG-017 - Rechaza descuento superior al subtotal' =>
        'if($discount>$subtotal)',
    'BUG-018 - Limita los métodos de pago permitidos' =>
        "['efectivo','transferencia','tarjeta','qr']",
    'BUG-019 - Exige cantidades enteras y al menos un producto en compra' =>
        'Agrega al menos un producto con cantidad mayor que cero.',
    'BUG-020 - Impide que el ajuste deje stock negativo' =>
        'if($after<0)',
];
 

// ======================================================
// NUEVAS PRUEBAS DE INTERFAZ UI-1 A UI-17
// ======================================================

$nuevasPruebas = [
    'UI-1 - Rechaza precio de compra negativo' =>
        "if (\$cost < 0 || \$stock < 0 || \$minStock < 0)",

    'UI-2 - Rechaza precio de venta negativo' =>
        'if ($price <= 0)',

    'UI-3 - Rechaza stock negativo' =>
        "if (\$cost < 0 || \$stock < 0 || \$minStock < 0)",

    'UI-4 - Rechaza stock decimal' =>
        "'/^\\d+\$/'",

    'UI-5 - Rechaza documento con letras' =>
        "'/^[0-9]{5,20}\$/'",

    'UI-6 - Rechaza correo de cliente inválido' =>
        'FILTER_VALIDATE_EMAIL',

    'UI-7 - Evita documentos de cliente duplicados' =>
        'SELECT id FROM customers WHERE document=? AND id<>? LIMIT 1',

    'UI-8 - Valida longitud del teléfono del cliente' =>
        "'/^[0-9]{7,15}\$/'",

    'UI-9 - Rechaza nombres de cliente con números' =>
        "valid_name(\$data['name'])",

    'UI-10 - Rechaza documento de cliente vacío' =>
        "trim(\$data['document'])",

    'UI-11 - Rechaza documento compuesto por espacios' =>
        "trim(\$data['document'])",

    'UI-12 - Rechaza teléfono de cliente vacío' =>
        "trim(\$data['phone'])",

    'UI-13 - Rechaza teléfono compuesto por espacios' =>
        "trim(\$data['phone'])",

    'UI-14 - Exige nombre del proveedor' =>
        "if (\$data['name'] === '')",

    'UI-15 - Rechaza letras en teléfono del proveedor' =>
        "preg_match('/^[0-9]{7,15}\$/',\$data['phone'])",

    'UI-16 - Rechaza correo inválido del proveedor' =>
        "filter_var(\$data['email'],FILTER_VALIDATE_EMAIL)",

    'UI-17 - Exige nombre de categoría' =>
        "trim(\$name)",
];

// Incorporar las nuevas pruebas a las existentes.
$tests = array_merge($tests, $nuevasPruebas);

$total = count($tests);
$passed = 0;
$failed = [];

echo "PRUEBAS DE REGRESIÓN - CRISTIAN SYSTEM\n";
echo "Tipo: verificación estática del código fuente\n";
echo str_repeat('-', 58) . "\n";

foreach ($tests as $name => $needle) {
    $ok = strpos($source, $needle) !== false;
    if ($ok) {
        $passed++;
        echo "[APROBADO] $name\n";
    } else {
        $failed[] = $name;
        echo "[FALLÓ]    $name\n";
    }
}

echo str_repeat('-', 58) . "\n";
echo "Total: $total | Aprobadas: $passed | Fallidas: " . count($failed) . "\n";

if ($failed) {
    echo "\nRevisar las validaciones indicadas como FALLÓ.\n";
    exit(1);
}

echo "Resultado: las 20 validaciones esperadas están presentes en actions.php.\n";
echo "Nota: esto no reemplaza la ejecución de pruebas funcionales desde el navegador.\n";
exit(0);
