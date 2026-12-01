<?php 
date_default_timezone_set('America/Argentina/Buenos_Aires');
requireRol('admin');

$seccion = $_GET['seccion'] ?? 'listado';

$vistas = [
    'listado' => __DIR__ . '/reportesListado.php',
];

// El informe imprimible es un documento propio, sin la interfaz de administración.
if (($_GET['imprimir'] ?? '') === '1' && $seccion === 'listado') {
    require $vistas['listado'];
    return;
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reportes — Administración — Volaré</title>
        <link rel="icon" href="<?= url('favicon.ico') ?>" sizes="any">
        <link rel="icon" href="<?= url('public/img/aerologo.webp') ?>" type="image/webp">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
        
        <link rel="stylesheet" href="<?= url('public/css/admin.css') ?>?v=<?= time() ?>">
        <link rel="stylesheet" href="<?= url('public/css/layout/headerAdmin.css') ?>">
        <link rel="stylesheet" href="<?= url('public/css/components/tablaLista.css') ?>?v=<?= time() ?>">
        <link rel="stylesheet" href="<?= url('public/css/bootstrap-icons.css') ?>">
        <link rel="stylesheet" href="<?= url('public/css/accesibilidad.css') ?>">
        <link rel="stylesheet" href="<?= url('public/css/layout/reportes.css') ?>">
    </head>
    <body>
        <?php require __DIR__ . '/../layouts/skipLink.php'; ?>
        <div class="d-flex min-vh-100 row g-0 m-0 p-2 pe-2">

            <aside class="admin-sidebar text-white d-none d-md-block col-md-3 col-xxl-2 pe-1">
                <?php require __DIR__ . '/../layouts/sidebarAdmin.php'; ?>
            </aside>

            <div class="admin-main col-12 col-md-9 col-xxl-10 bg-light rounded-3 overflow-hidden ">

                <header class="admin-header">
                    <?php require __DIR__ . '/../layouts/headerAdmin.php'; ?>
                </header>

                <main id="contenido" tabindex="-1" class="container-fluid d-flex flex-column gap-3 p-2 admin-content ">
                    <?php 
                        if (!isset($vistas[$seccion])) {
                            http_response_code(404);
                            echo '<h1>Sección no encontrada</h1>';
                        } else {
                            require $vistas[$seccion];
                        }
                    ?>
                </main>
            </div>
        </div>

        <?php require_once __DIR__ . '/../layouts/footer.php'; ?>

        <?php require __DIR__ . '/../components/menuMobileAdmin.php' ?>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
        <script src="<?= url('public/js/admin/sidebar.js') ?>"></script>
        <script src="<?= url('public/js/admin/reportesListado.js') ?>?v=<?= filemtime(__DIR__ . '/../../../public/js/admin/reportesListado.js') ?>"></script>
    </body>
</html>