<?php

// Cargar las acciones del sistema
require_once __DIR__ . '/actions.php';

// Ruta principal del proyecto
$rutaPrincipal = dirname(__DIR__, 2);

// Ruta de los módulos
$rutaModulos = $rutaPrincipal . '/modules/';

?>
<!doctype html>
<html lang="es">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>CRISTIAN SYSTEM</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>
body {
    background: #f4f6fb;
}

.app {
    display: flex;
    min-height: 100vh;
}

.side {
    width: 245px;
    background: #17243a;
    color: #fff;
    padding: 22px 14px;
    flex-shrink: 0;
}

.brand {
    font-size: 21px;
    font-weight: 800;
    padding: 8px 12px 25px;
}

.side a {
    display: block;
    color: #d9e2f2;
    text-decoration: none;
    padding: 10px 12px;
    border-radius: 8px;
    margin: 3px 0;
}

.side a:hover,
.side a.active {
    background: #2b4264;
    color: white;
}

.main {
    flex: 1;
    min-width: 0;
}

.top {
    background: white;
    padding: 16px 26px;
    display: flex;
    justify-content: space-between;
    box-shadow: 0 2px 8px #17243a10;
}

.content {
    padding: 26px;
    max-width: 1400px;
    margin: auto;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.card,
.panel {
    background: white;
    border-radius: 12px;
    padding: 19px;
    margin-bottom: 18px;
    box-shadow: 0 3px 15px #17243a0b;
}

.card strong {
    font-size: 25px;
    display: block;
    margin-top: 8px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px;
}

.form-control,
input,
select,
textarea {
    padding: 10px;
    border: 1px solid #d8deea;
    border-radius: 7px;
    width: 100%;
    box-sizing: border-box;
    margin: 5px 0 12px;
}

.btn {
    display: inline-block;
    padding: 10px 15px;
    border: 0;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
}

.btn-primary {
    background: #315fbd;
    color: #fff;
}

.btn-light {
    background: #e8edf5;
    color: #24344d;
}

.table-wrap {
    overflow: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    text-align: left;
    padding: 11px;
    border-bottom: 1px solid #edf0f5;
}

th {
    background: #f7f9fc;
}

.alert {
    padding: 12px;
    border-radius: 8px;
    margin: 10px 0;
}

.error {
    background: #ffe9e9;
    color: #a32222;
}

.success {
    background: #e7f8ed;
    color: #176c37;
}

.muted {
    color: #748097;
    font-size: 13px;
}

.actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.badge {
    background: #e8efff;
    padding: 4px 8px;
    border-radius: 20px;
}

.low {
    color: #b3261e;
    font-weight: bold;
}

.inline {
    display: inline;
}

.small {
    width: auto;
}

@media(max-width:760px) {
    .side {
        width: 180px;
    }

    .content {
        padding: 14px;
    }
}

@media(max-width:560px) {
    .app {
        display: block;
    }

    .side {
        width: auto;
    }

    .side nav {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .top {
        padding: 12px;
    }
}
</style>

</head>

<body>

<div class="app">

<!-- MENÚ LATERAL -->
<aside class="side">

    <div class="brand">
        CRISTIAN <b>SYSTEM</b>
    </div>

    <nav>

        <?php

        $links = [
            'dashboard' => 'Dashboard',
            'products' => 'Productos',
            'categories' => 'Categorías',
            'customers' => 'Clientes',
            'suppliers' => 'Proveedores',
            'purchases' => 'Compras',
            'sales' => 'Ventas',
            'returns' => 'Devoluciones',
            'movements' => 'Movimientos',
            'reports' => 'Reportes',
            'users' => 'Usuarios',
            'audit' => 'Auditoría'
        ];

        foreach ($links as $key => $label) {

            if (
                in_array($key, ['users', 'audit'], true)
                && $role !== 'admin'
            ) {
                continue;
            }

            if (
                in_array(
                    $key,
                    [
                        'categories',
                        'customers',
                        'suppliers',
                        'purchases',
                        'returns',
                        'movements'
                    ],
                    true
                )
                && $role === 'vendedor'
            ) {
                continue;
            }

            echo '<a class="' .
                ($page === $key ? 'active' : '') .
                '" href="?p=' . $key . '">' .
                h($label) .
                '</a>';
        }

        ?>

        <a href="?p=profile">Mi cuenta</a>

        <a href="logout.php">Cerrar sesión</a>

    </nav>

</aside>

<!-- CONTENIDO PRINCIPAL -->
<main class="main">

    <!-- ENCABEZADO -->
    <header class="top">

        <b>
            <?= h($_SESSION['full_name']) ?>
        </b>

        <span class="muted">
            Rol: <?= h($role) ?> · Sistema de ventas e inventario
        </span>

    </header>

    <!-- CONTENIDO DE LAS VISTAS -->
    <div class="content">

        <?php if (!empty($flash)): ?>

            <div class="alert <?= h($flash['type']) ?>">
                <?= h($flash['msg']) ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($error)): ?>

            <div class="alert error">
                <?= h($error) ?>
            </div>

        <?php endif; ?>

        <?php

        // Cargar las vistas según el módulo seleccionado

        switch ($page) {

            case 'profile':

                $archivoVista = 'perfil/perfil.php';
                break;

            case 'dashboard':

                $archivoVista = 'dashboard/dashboard.php';
                break;

            case 'products':
            case 'product_form':

                $archivoVista = 'productos/productos.php';
                break;

            case 'customers':
            case 'suppliers':
            case 'categories':

                $archivoVista = 'catalogos/catalogos.php';
                break;

            case 'users':

                $archivoVista = 'usuarios/usuarios.php';
                break;

            case 'sales':
            case 'sale_form':

                $archivoVista = 'ventas/ventas.php';
                break;

            case 'purchases':
            case 'purchase_form':

                $archivoVista = 'compras/compras.php';
                break;

            case 'movements':

                $archivoVista = 'inventario/inventario.php';
                break;

            case 'returns':

                $archivoVista = 'devoluciones/devoluciones.php';
                break;

            case 'reports':

                $archivoVista = 'reportes/reportes.php';
                break;

            case 'audit':

                $archivoVista = 'auditoria/auditoria.php';
                break;

            default:

                $archivoVista = null;
                break;
        }

        // Comprobar que la vista exista antes de cargarla

        if ($archivoVista !== null) {

            $rutaCompleta = $rutaModulos . $archivoVista;

            if (is_file($rutaCompleta)) {

                require $rutaCompleta;

            } else {

                echo '<div class="alert error">';
                echo '<strong>Error:</strong> No se encontró la vista solicitada.';
                echo '<br>';
                echo 'Archivo esperado: ';
                echo htmlspecialchars($rutaCompleta, ENT_QUOTES, 'UTF-8');
                echo '</div>';

            }

        } else {

            http_response_code(404);

            echo '<h1>Página no encontrada</h1>';

            echo '<p>El módulo solicitado no existe.</p>';

        }

        ?>

    </div>

</main>

</div>

<!-- VALIDACIÓN DE CAMPOS DE NOMBRES -->
<script>

document.querySelectorAll('input.name-only').forEach(function(input) {

    input.addEventListener('input', function() {

        this.value = this.value.replace(
            /[^A-Za-zÁÉÍÓÚÜÑáéíóúüñÀ-ÿ .'-]/g,
            ''
        );

    });

});

</script>

</body>
</html>