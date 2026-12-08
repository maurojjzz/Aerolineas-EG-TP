<?php
    require_once __DIR__ . '/../../config/conexion.php';
    require_once __DIR__ . '/../../controllers/AerolineaController.php';

    $aerolineaController = new AerolineaController($link);
    $aerolineas = $aerolineaController->listarAerolineas();

?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registro de CEO — Volaré</title>
        <link rel="icon" href="<?= url('favicon.ico') ?>" sizes="any">
        <link rel="icon" href="<?= url('public/img/aerologo.webp') ?>" type="image/webp">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
        <link rel="stylesheet" href="<?= url('public/css/bootstrap-icons.css') ?>">

        <link rel="stylesheet" href="<?= url('public/css/layout/signUp.css') ?>?v=<?= time() ?>">
        <link rel="stylesheet" href="<?= url('public/css/layout/header.css') ?>">
        <link rel="stylesheet" href="<?= url('public/css/components/menuMobile.css') ?>">

            <link rel="stylesheet" href="<?= url('public/css/accesibilidad.css') ?>">
    </head>

    <body class="container-fluid overflow-x-hidden p-0 m-0 d-flex flex-column align-items-center"> 
        <?php require './src/views/layouts/header.php' ?>
        
        <main id="contenido" tabindex="-1" class="container-xxl main-section row p-0 m-0">
            
            <?php require __DIR__ . '/../components/alertToast.php';  ?>

            <div class="d-none d-lg-flex col-lg-4  mt-5 pt-3  h-100">
                
                <div class="hero-content text-left mt-5 user-select-none">
                    <p class="h5 fw-bold">Volaré</p>
                    <p class="hero-slogan">SOLICITA TU <span>REGISTRO</span> COMO CEO</p>
                    <p class="fs-6">Sé parte de nuestra comunidad de aerolíneas. Completá el formulario y nuestro equipo revisará tu solicitud antes de activar tu cuenta.</p>
                </div>
            </div>

            <div class="col-12 col-lg-8 d-flex flex-column align-items-center justify-content-center pt-5  ">
                <form action="<?= url('src/routes/usuarios.php?accion=registrar-ceo') ?>" method="POST" id="formRegistroCEO" class="formContainer rounded-3 shadow-lg p-4  " data-loading-form >
                    <p class="small text-secondary mb-2">Los campos con <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">asterisco</span> son obligatorios.</p>
                    <h1 class="fs-1 fw-semibold titleForm">Registrarme como CEO</h1>
                    <p class="text-muted text-break">Completá tus datos para solicitar el registro de tu aerolínea.</p>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-4 ">
                        <div class="form-group d-flex flex-column p-0  w-100">
                            <label class="form-label-t" id="labNombre" for="nombre">Nombre: <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="text" name="nombre" id="nombre" class="form-control ctm-inp" required autocomplete="given-name" placeholder="Ingresá tu nombre" aria-describedby="infoNombre">
                            <p id="infoNombre" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                        
                        <div class="form-group d-flex flex-column w-100">
                            <label class="form-label-t" id="labApellido" for="apellido">Apellido: <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="text" name="apellido" id="apellido" class="form-control ctm-inp" required autocomplete="family-name" placeholder="Ingresá tu apellido" aria-describedby="infoApellido">
                            <p id="infoApellido" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-4 ">
                        <div class="form-group d-flex flex-column p-0  w-100 ">
                            <label class="form-label-t" id="labNumeroDocumento" for="numero_documento">N° de documento: <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <select class="form-select w-25" name="tipo_documento" id="tipo_documento" aria-label="Tipo de documento">
                                    <option value="DNI" selected>DNI</option>
                                    <option value="pasaporte">Pasaporte</option>
                                    <option value="lc">LC</option>
                                    <option value="le">LE</option>
                                </select>

                                <input
                                    type="text"
                                    class="form-control w-75"
                                    name="numero_documento"
                                    id="numero_documento"
                                    placeholder="Número de documento"
                                    required
                                    aria-describedby="infoNumeroDocumento"
                                >
                            </div>
                            <p id="infoNumeroDocumento" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                        
                        <div class="form-group d-flex flex-column w-100">
                            <label class="form-label-t" id="labEmail" for="email">Email: <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="email" name="email" id="email" class="form-control ctm-inp" required autocomplete="email" placeholder="Ingresá tu email" aria-describedby="infoEmail">
                            <p id="infoEmail" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-4 ">
                        <div class="form-group d-flex flex-column p-0  w-100">
                            <label class="form-label-t" id="labTelefono" for="telefono">Teléfono: <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="tel" name="telefono" id="telefono" class="form-control ctm-inp" required pattern="[0-9+() -]{7,}" maxlength="25" autocomplete="tel" placeholder="Ingresá tu teléfono" aria-describedby="infoTelefono">
                            <p id="infoTelefono" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                        
                        <div class="form-group d-flex flex-column w-100">
                            <label class="form-label-t" id="labFechaNacimiento" for="fecha_nacimiento">Fecha de nacimiento: <span class="text-danger" aria-hidden="true">*</span></label>
                            <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control ctm-inp" required max="<?= date('Y-m-d', strtotime('-18 years')) ?>" aria-describedby="infoFechaNacimiento">
                            <p id="infoFechaNacimiento" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-4">

                        <div class="form-group d-flex flex-column p-0 w-100">
                            <label class="form-label-t" id="labContrasena" for="contrasena">Contraseña: <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group has-validation">
                            <input type="password" name="contrasena" id="contrasena" class="form-control ctm-inp" required minlength="8" autocomplete="new-password" placeholder="Ingrese su contraseña"
                                data-bs-toggle="tooltip" data-bs-placement="top"
                                title="La contraseña debe tener al menos 8 caracteres."
                                aria-describedby="infoContrasena">
                                <button class="btn btn-outline-secondary" type="button" id="btnVerContrasena" aria-label="Mostrar contraseña" aria-pressed="false" aria-controls="contrasena">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p id="infoContrasena" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>

                        <div class="form-group d-flex flex-column w-100">
                            <label class="form-label-t" id="labConfirmarContrasena" for="confirmar_contrasena">Confirmar contraseña: <span class="text-danger" aria-hidden="true">*</span></label>

                            <div class="input-group has-validation">
                                <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" class="form-control ctm-inp" required autocomplete="new-password" placeholder="Repetí tu contraseña" aria-describedby="infoConfirmarContrasena">
                                <button class="btn btn-outline-secondary" type="button" id="btnVerConfirmarContrasena" aria-label="Mostrar confirmación de contraseña" aria-pressed="false" aria-controls="confirmar_contrasena">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p id="infoConfirmarContrasena" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-4">

                        <div class="form-group d-flex flex-column p-0  w-100 ">
                            <label class="form-label-t" id="labAerolinea" for="aerolinea">Aerolínea solicitada:</label>
                            <div class="input-group">
                                <select class="form-select w-100" name="aerolinea" id="aerolinea" required aria-describedby="infoAerolinea">
                                    <option value="" disabled selected>Seleccioná tu aerolínea</option>
                                    <?php foreach($aerolineas as $aero): 
                                        if($aero->getActivo() == 1): ?>
                                            <option value="<?= htmlspecialchars($aero->getIdAerolinea()) ?>" class="text-truncate text-uppercase"  >
                                                <?= htmlspecialchars($aero->getNombreAerolinea()) ?> ( <?= htmlspecialchars($aero->getCodigoIATA()) ?>  )
                                            </option>
                                    <?php endif; ?>
                                    <?php endforeach; ?>

                                    
                                </select>

                            </div>
                            <p id="infoAerolinea" class="text-break text-center form-text-info text-danger fs-6" aria-live="polite"></p>
                        </div>

                        

                        <div class="form-group d-flex flex-column w-100">

                        </div>
                    </div>

                    <button type="submit" class="btn btnLogin py-2 w-100 d-flex align-items-center justify-content-center gap-2 mt-3">
                        <img src=" <?= url('public/img/icons/agregar-usuario.png') ?>" alt="" aria-hidden="true" class="iconoBtnLgn">
                        <span class="fs-5 fw-medium">Crear CEO</span>
                    </button>

                    <a href="<?= url('index.php?pagina=login') ?>" class="d-block text-decoration-none text-center fs-6 mt-4" ><span class="text-dark">¿Ya tienes cuenta?</span> Inicia sesión</a>
                    
                </form>
            </div>
        </main>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
        <script src="<?= url('public/js/admin/validacionRegistro.js') ?>"></script>
        <script src="<?= url('public/js/admin/actionLoading.js') ?>"></script>
        <script>
        (function () {
            const pares = [
                { btnId: 'btnVerContrasena', inputId: 'contrasena', labelMostrar: 'Mostrar contraseña', labelOcultar: 'Ocultar contraseña' },
                { btnId: 'btnVerConfirmarContrasena', inputId: 'confirmar_contrasena', labelMostrar: 'Mostrar confirmación de contraseña', labelOcultar: 'Ocultar confirmación de contraseña' }
            ];

            pares.forEach(({ btnId, inputId, labelMostrar, labelOcultar }) => {
                const btn = document.getElementById(btnId);
                const input = document.getElementById(inputId);
                if (!btn || !input) return;

                btn.addEventListener('click', function () {
                    const mostrar = input.type === 'password';
                    input.type = mostrar ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
                    btn.setAttribute('aria-label', mostrar ? labelOcultar : labelMostrar);

                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.classList.toggle('bi-eye', !mostrar);
                        icon.classList.toggle('bi-eye-slash', mostrar);
                    }
                });
            });
        })();
        </script>
    </body>

</html>