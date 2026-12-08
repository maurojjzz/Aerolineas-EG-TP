<?php
date_default_timezone_set('America/Argentina/Buenos_Aires');
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../controllers/ReservaController.php';
require_once __DIR__ . '/../../controllers/UsuarioController.php';
require_once __DIR__ . '/../../controllers/PromocionController.php';

$idVuelo       = (int)($_GET['idVuelo'] ?? 0);
$idVueloVuelta = (int)($_GET['idVueloVuelta'] ?? 0);
$pasajerosSolicitados = (int)($_POST['cantPasajeros'] ?? $_GET['pasajeros'] ?? 1);
$pasajeros     = max(1, min(9, $pasajerosSolicitados));

if (!$idVuelo) redirect('index.php?pagina=buscar-vuelos');

if ($idVueloVuelta > 0 && $idVueloVuelta === $idVuelo) {
    flash_set('error', 'Los vuelos de ida y vuelta deben ser distintos.');
    redirect('index.php?pagina=buscar-vuelos');
}

$ctrl  = new ReservaController($link);
$ctrlUsu = new UsuarioController($link);
$promoCtrl = new PromocionController($link);
$vuelo = $ctrl->obtenerVueloParaReservar($idVuelo);

if (!$vuelo) {
    flash_set('error', 'El vuelo no está disponible.');
    redirect('index.php?pagina=buscar-vuelos');
}

if ($pasajeros > (int)$vuelo['asientosDisponibles']) {
    flash_set('error', 'No hay suficientes asientos disponibles para el vuelo de ida.');
    redirect('index.php?pagina=buscar-vuelos');
}

$vueloVuelta = null;
if ($idVueloVuelta > 0) {
    $vueloVuelta = $ctrl->obtenerVueloParaReservar($idVueloVuelta);

    if (!$vueloVuelta) {
        flash_set('error', 'El vuelo de vuelta no está disponible.');
        redirect('index.php?pagina=buscar-vuelos');
    }

    if ($pasajeros > (int)$vueloVuelta['asientosDisponibles']) {
        flash_set('error', 'No hay suficientes asientos disponibles para el vuelo de vuelta.');
        redirect('index.php?pagina=buscar-vuelos');
    }

    $errorVuelta = $ctrl->validarVueloVuelta($vuelo, $vueloVuelta);
    if ($errorVuelta !== null) {
        flash_set('error', $errorVuelta);
        redirect('index.php?pagina=buscar-vuelos');
    }
}

$asientosDisponibles = max(0, (int)($vuelo['asientosDisponibles'] ?? 0));
if (is_array($vueloVuelta)) {
    $asientosDisponibles = min($asientosDisponibles, max(0, (int)($vueloVuelta['asientosDisponibles'] ?? 0)));
}

$maxOpciones = min(9, $asientosDisponibles);
if ($asientosDisponibles <= 0) {
    $pasajeros = 0;
} else {
    $pasajeros = max(1, min($pasajeros, $maxOpciones));
}

$user = usuarioActual();

$u = $ctrlUsu->obtenerUsuarioPorId($user['idUsuario']);

$esIdaVuelta = $vueloVuelta !== null;
$precioTotal = 0.0;

$tramos = [
    ['vuelo' => $vuelo, 'titulo' => 'Vuelo de ida'],
];

if ($vueloVuelta) {
    $tramos[] = ['vuelo' => $vueloVuelta, 'titulo' => 'Vuelo de vuelta'];
}

$tramosData = [];
foreach ($tramos as $tramo) {
    $vueloResumen = $tramo['vuelo'];

    $salidaTs   = strtotime($vueloResumen['fechaHoraSalidaVuelo']);
    $llegadaTs  = strtotime($vueloResumen['fechaHoraLlegadaVuelo']);
    $diffMin    = max(0, (int)round(($llegadaTs - $salidaTs) / 60));
    $subtotal   = (float)$vueloResumen['precioVuelo'] * $pasajeros;

    // Obtener promociones aplicables y calcular descuento compuesto (tope 80%)
    $promos = $promoCtrl->obtenerPromosAplicables(
        (int)$vueloResumen['idVuelo'],
        (int)$vueloResumen['idAerolinea'],
        $vueloResumen['codigoOrigen'] ?? '',
        $vueloResumen['codigoDestino'] ?? ''
    );

    $calculo = PromocionController::calcularDescuento($promos);
    $descuentoTotal = $calculo['descuentoTotal'];
    $promosAplicadas = $calculo['promosAplicadas'];
    $promosNombres = $calculo['promosNombres'];
    $subtotalConDescuento = round($subtotal * (1 - $descuentoTotal / 100), 2);
    $precioTotal += $subtotalConDescuento;

    $tramosData[] = [
        'vuelo'            => $vueloResumen,
        'titulo'           => $tramo['titulo'],
        'fechaSalida'      => date('d/m/Y', $salidaTs),
        'horaSalida'       => date('H:i', $salidaTs),
        'fechaLlegada'     => date('d/m/Y', $llegadaTs),
        'horaLlegada'      => date('H:i', $llegadaTs),
        'duracion'         => intdiv($diffMin, 60) . 'h ' . str_pad((string)($diffMin % 60), 2, '0', STR_PAD_LEFT) . 'm',
        'subtotal'         => $subtotalConDescuento,
        'precioBase'       => $subtotal,
        'promocion'        => $calculo['promoPrincipal'],
        'descuentoPct'     => $descuentoTotal,
        'promos_aplicadas' => $promosAplicadas,
        'promos_nombres'   => $promosNombres,
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar vuelo — Volaré</title>
    <link rel="icon" href="<?= url('favicon.ico') ?>" sizes="any">
    <link rel="icon" href="<?= url('public/img/aerologo.webp') ?>" type="image/webp">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('public/css/layout/header.css') ?>">
    <link rel="stylesheet" href="<?= url('public/css/components/menuMobile.css') ?>">
    <link rel="stylesheet" href="<?= url('public/css/layout/reservas.css') ?>">
    <link rel="stylesheet" href="<?= url('public/css/layout/reservarVuelo.css') ?>">
    <link rel="stylesheet" href="<?= url('public/css/accesibilidad.css') ?>">
</head>
<body class="container-fluid overflow-x-hidden p-0 m-0">

<?php require './src/views/layouts/header.php'; ?>

<div style="min-height:100vh;">
<main id="contenido" tabindex="-1" class="container-xxl py-4 px-3 px-lg-5">
    <?php $migas = [['label' => 'Reservar vuelo']]; require __DIR__ . '/../components/breadcrumbCliente.php'; ?>

    <div class="titulo-cuadro text-center mb-4">
        <p class="h5 fw-bold mb-1">Paso 2 de 3</p>
        <h1 class="fs-2 fw-bold">Confirmá tu reserva</h1>
        <p>Revisá tus datos y confirmá la reserva en pocos pasos.</p>
    </div>

    <!-- Stepper -->
    <div class="d-flex align-items-center justify-content-center mb-4 px-2">
        <div class="d-flex align-items-center gap-1" style="max-width:500px;width:100%;">
            <!-- Paso 1 -->
            <div class="d-flex flex-column align-items-center">
                <div class="step-circle bg-primary text-white">1</div>
                <small class="text-dark fw-semibold mt-1" style="font-size:0.7rem;white-space:nowrap;">Selección</small>
            </div>
            <div class="step-line done"></div>
            <!-- Paso 2 -->
            <div class="d-flex flex-column align-items-center">
                <div class="step-circle bg-primary text-white">2</div>
                <small class="text-dark mt-1 fw-semibold" style="font-size:0.7rem;white-space:nowrap;">Tus datos</small>
            </div>
            <div class="step-line"></div>
            <!-- Paso 3 -->
            <div class="d-flex flex-column align-items-center">
                <div class="step-circle bg-white text-secondary border">3</div>
                <small class="text-dark fw-semibold mt-1" style="font-size:0.7rem;white-space:nowrap;">Confirmación</small>
            </div>
        </div>
    </div>

    <!-- Layout 2 columnas -->
    <div class="row g-4 justify-content-center">

        <!-- Columna izquierda: datos del pasajero -->
        <div class="col-12 col-lg-5">
            <div class="bg-white rounded-4 shadow p-4">

                <div class="d-flex align-items-center gap-2 mb-3">
                    <span style="font-size:1.3rem;"><span aria-hidden="true">👤</span></span>
                    <h2 class="h4 fw-bold m-0 fs-5">Datos del pasajero</h2>
                </div>

                <p class="text-muted mb-3" style="font-size:0.85rem;">
                    Estos son tus datos registrados. Si necesitás modificarlos, podés hacerlo desde
                    <a href="<?= url('index.php?pagina=perfil') ?>" class="text-primary">Mi perfil</a>.
                </p>

                <div class="row g-3">
                    <div class="col-6">
                        <div class="campo-readonly">
                            <label>Nombre</label>
                            <p><?= htmlspecialchars($u['nombre']) ?></p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="campo-readonly">
                            <label>Apellido</label>
                            <p><?= htmlspecialchars($u['apellido']) ?></p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="campo-readonly">
                            <label>Tipo de documento</label>
                            <p><?= htmlspecialchars(strtoupper($u['tipoDocumento'])) ?></p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="campo-readonly">
                            <label>Número de documento</label>
                            <p><?= htmlspecialchars($u['nroDocumento']) ?></p>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="campo-readonly">
                            <label>Correo electrónico</label>
                            <p><?= htmlspecialchars($u['email']) ?></p>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="campo-readonly">
                            <label>Teléfono</label>
                            <p><?= htmlspecialchars($u['telefono']) ?></p>
                        </div>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-3" style="background:#f0f4ff;font-size:0.82rem;color:#444;">
                    <span aria-hidden="true">🔒</span> Tus datos están protegidos y serán utilizados únicamente para esta reserva.
                </div>

            </div>
        </div>

        <!-- Columna derecha: resumen de la reserva -->
        <div class="col-12 col-lg-7">
            <div class="bg-white rounded-4 shadow p-4 resumen-card">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="h4 fw-bold m-0 fs-5">Resumen de la reserva</h2>
                    </div>
                    <span class="badge-estado-pend">Pendiente de pago</span>
                </div>

                <!-- Selector editable de cantidad de pasajeros -->
                <div class="mb-3 p-3 rounded-3 bg-light border">
                    <label for="selectPasajerosReserva" class="form-label fw-semibold mb-1">
                        Cantidad de pasajeros
                    </label>
                    <select id="selectPasajerosReserva"
                            class="form-select"
                            data-asientos-disponibles="<?= $asientosDisponibles ?>"
                            data-max-permitido="<?= $maxOpciones ?>"
                            <?= $asientosDisponibles < 1 ? 'disabled' : '' ?>>
                        <?php if ($asientosDisponibles < 1): ?>
                            <option value="0" selected>Sin asientos disponibles</option>
                        <?php else: ?>
                            <?php for ($i = 1; $i <= $maxOpciones; $i++): ?>
                                <option value="<?= $i ?>" <?= $i === $pasajeros ? 'selected' : '' ?>>
                                    <?= $i ?> <?= $i === 1 ? 'Pasajero' : 'Pasajeros' ?>
                                </option>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted d-block mt-1">
                        Asientos disponibles<?= $esIdaVuelta ? ' (mínimo ida/vuelta)' : '' ?>:
                        <strong><?= $asientosDisponibles ?></strong>
                    </small>
                    <div id="errorPasajerosReserva" class="text-danger small mt-1 d-none" role="alert"></div>
                </div>

                <?php foreach ($tramosData as $i => $tramo): ?>
                    <div class="<?= $i > 0 ? 'border-top pt-4 mt-4' : '' ?> js-tramo-resumen"
                         data-precio-unitario="<?= htmlspecialchars((string)(float)$tramo['vuelo']['precioVuelo']) ?>"
                         data-descuento-pct="<?= htmlspecialchars((string)(float)$tramo['descuentoPct']) ?>">
                        <?php if ($esIdaVuelta): ?>
                            <p class="text-uppercase text-muted fw-bold mb-3" style="font-size:0.75rem;letter-spacing:1px;">
                                <?= htmlspecialchars($tramo['titulo']) ?>
                            </p>
                        <?php endif; ?>

                        <!-- Aerolínea -->
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <?php if ($tramo['vuelo']['logoUrl'] && $tramo['vuelo']['logoUrl'] !== '0'): ?>
                                <img src="<?= htmlspecialchars($tramo['vuelo']['logoUrl']) ?>"
                                    style="width:40px;height:40px;object-fit:contain;" alt="logo">
                            <?php else: ?>
                                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center"
                                    style="width:40px;height:40px;">
                                    <span class="text-white fw-bold" style="font-size:0.7rem;">
                                        <?= htmlspecialchars(substr($tramo['vuelo']['codigoIATA'], 0, 2)) ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <div>
                                <p class="fw-semibold m-0" style="font-size:0.9rem;"><?= htmlspecialchars($tramo['vuelo']['nombreAerolinea']) ?></p>
                                <p class="text-muted m-0" style="font-size:0.75rem;"><?= htmlspecialchars($tramo['vuelo']['codigoIATA']) ?></p>
                            </div>
                        </div>

                        <!-- Ruta -->
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="text-center" style="min-width:80px;">
                                <p class="fw-bold fs-5 m-0"><?= $tramo['horaSalida'] ?></p>
                                <p class="fw-semibold m-0" style="font-size:0.85rem;">
                                    <?= htmlspecialchars($tramo['vuelo']['origenVuelo']) ?>
                                </p>
                                <p class="text-muted m-0" style="font-size:0.75rem;"><?= $tramo['fechaSalida'] ?></p>
                            </div>
                            <div class="linea-vuelo-sm mx-2"></div>
                            <div class="text-center" style="min-width:80px;">
                                <p class="fw-bold fs-5 m-0"><?= $tramo['horaLlegada'] ?></p>
                                <p class="fw-semibold m-0" style="font-size:0.85rem;">
                                    <?= htmlspecialchars($tramo['vuelo']['destinoVuelo']) ?>
                                </p>
                                <p class="text-muted m-0" style="font-size:0.75rem;"><?= $tramo['fechaLlegada'] ?></p>
                            </div>
                        </div>

                        <hr class="my-2">

                        <!-- Detalles -->
                        <div class="d-flex flex-column gap-2 mb-3" style="font-size:0.85rem;">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><span aria-hidden="true">📅</span> Fecha de salida</span>
                                <span><?= $tramo['fechaSalida'] ?> · <?= $tramo['horaSalida'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><span aria-hidden="true">📅</span> Fecha de llegada</span>
                                <span><?= $tramo['fechaLlegada'] ?> · <?= $tramo['horaLlegada'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><span aria-hidden="true">⏱</span> Duración</span>
                                <span><?= $tramo['duracion'] ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><span aria-hidden="true">👥</span> Pasajeros</span>
                                <span class="js-pasajeros-label"><?= $pasajeros ?> pasajero<?= $pasajeros !== 1 ? 's' : '' ?></span>
                            </div>
                        </div>

                        <hr class="my-2">

                        <!-- Precio -->
                        <div class="d-flex flex-column gap-1 mb-3" style="font-size:0.85rem;">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted js-tarifa-label">Tarifa base (x<?= $pasajeros ?>)</span>
                                <span>$ <?= number_format((float)$tramo['vuelo']['precioVuelo'], 2, ',', '.') ?> c/u</span>
                            </div>
                            <?php if (!empty($tramo['promos_aplicadas'])): ?>
                                <div class="mb-2">
                                    <span class="badge bg-success me-1"><span aria-hidden="true">🎉</span> -<?= (float)$tramo['descuentoPct'] ?>%</span>
                                    <?php if (count($tramo['promos_nombres']) > 1): ?>
                                        <span class="text-muted small" title="<?= htmlspecialchars(implode(' + ', $tramo['promos_nombres'])) ?>">
                                            <?= count($tramo['promos_nombres']) ?> promos
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Descuento</span>
                                    <span class="text-success fw-semibold js-descuento-monto">- $ <?= number_format($tramo['precioBase'] - $tramo['subtotal'], 2, ',', '.') ?></span>
                                </div>
                                <?php foreach ($tramo['promos_aplicadas'] as $idx => $p): ?>
                                    <div class="d-flex justify-content-between small text-muted">
                                        <span><?= $idx + 1 ?>. <?= htmlspecialchars($p['nombre']) ?></span>
                                        <span>-<?= (float)$p['descuentoPorcentaje'] ?>%</span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <?php if ($esIdaVuelta): ?>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Subtotal <?= htmlspecialchars($tramo['titulo']) ?></span>
                                    <span class="fw-semibold js-subtotal-tramo">$ <?= number_format($tramo['subtotal'], 2, ',', '.') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                    <span class="fw-bold fs-5">TOTAL FINAL</span>
                    <span class="fw-bold fs-5" id="totalFinalReserva" style="color:#0d3262;">
                        $ <?= number_format($precioTotal, 2, ',', '.') ?>
                    </span>
                </div>

                <div class="alert alert-info p-2 mb-3" style="font-size:0.8rem;">
                    <?php if ($esIdaVuelta): ?>
                        Se crearán <strong>dos reservas independientes</strong>, una por la ida y otra por la vuelta.
                        Cada tramo se paga por separado desde "Mis Reservas". Si pagás solo uno, el otro queda
                        pendiente y se cancela a los 3 días.
                    <?php else: ?>
                        Una vez confirmes la reserva, pasará a estado <strong>pendiente de pago</strong>.
                        Podrás confirmar el pago desde "Mis Reservas".
                    <?php endif; ?>
                </div>

                <!-- Form oculto -->
                <form method="POST" action="<?= url('src/routes/reserva.php?accion=crear') ?>" id="formReserva" data-loading-form>
                    <input type="hidden" name="csrf_token"    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="idVuelo"       value="<?= $idVuelo ?>">
                    <?php if ($idVueloVuelta > 0): ?>
                        <input type="hidden" name="idVueloVuelta" value="<?= $idVueloVuelta ?>">
                    <?php endif; ?>
                    <input type="hidden" name="cantPasajeros" id="inputCantPasajeros" value="<?= $pasajeros ?>">
                </form>

                <button type="submit" form="formReserva"
                        id="btnConfirmarReserva"
                        class="btn btn-primary w-100 fw-semibold py-2 mb-2"
                        data-loading-text="Confirmando reserva..."
                        style="font-size:1rem;"
                        <?= $asientosDisponibles < 1 ? 'disabled' : '' ?>>
                    <?= $esIdaVuelta ? 'Confirmar y reservar ambos vuelos' : 'Confirmar y reservar' ?>
                </button>
                <a href="<?= url('index.php?pagina=cliente') ?>" class="btn btn-outline-secondary w-100">
                    Cancelar
                </a>

            </div>
        </div>

    </div>
</main>
</div>

<?php require_once './src/views/layouts/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const select = document.getElementById('selectPasajerosReserva');
    const hiddenInput = document.getElementById('inputCantPasajeros');
    const errorEl = document.getElementById('errorPasajerosReserva');
    const totalEl = document.getElementById('totalFinalReserva');
    const btnConfirmar = document.getElementById('btnConfirmarReserva');
    const form = document.getElementById('formReserva');

    if (!select || !hiddenInput || !form) return;

    const disponibles = parseInt(select.dataset.asientosDisponibles || '0', 10);
    const maxPermitido = parseInt(select.dataset.maxPermitido || '9', 10);
    const tramos = Array.from(document.querySelectorAll('.js-tramo-resumen'));

    function formatoARS(valor) {
        return '$ ' + Number(valor || 0).toLocaleString('es-AR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function mostrarError(mensaje) {
        select.classList.add('is-invalid');
        if (errorEl) {
            errorEl.textContent = mensaje;
            errorEl.classList.remove('d-none');
        }
        if (btnConfirmar) btnConfirmar.disabled = true;
    }

    function limpiarError() {
        select.classList.remove('is-invalid');
        if (errorEl) {
            errorEl.textContent = '';
            errorEl.classList.add('d-none');
        }
        if (btnConfirmar && disponibles > 0) btnConfirmar.disabled = false;
    }

    function recalcularResumen(cant) {
        let totalGeneral = 0;

        tramos.forEach((tramoEl) => {
            const precioUnitario = parseFloat(tramoEl.dataset.precioUnitario || '0');
            const descuentoPct = parseFloat(tramoEl.dataset.descuentoPct || '0');

            const precioBase = precioUnitario * cant;
            const descuentoMonto = precioBase * (descuentoPct / 100);
            const subtotalConDescuento = Math.round((precioBase - descuentoMonto) * 100) / 100;
            totalGeneral += subtotalConDescuento;

            const pasajerosLabel = tramoEl.querySelector('.js-pasajeros-label');
            if (pasajerosLabel) {
                pasajerosLabel.textContent = `${cant} pasajero${cant !== 1 ? 's' : ''}`;
            }

            const tarifaLabel = tramoEl.querySelector('.js-tarifa-label');
            if (tarifaLabel) {
                tarifaLabel.textContent = `Tarifa base (x${cant})`;
            }

            const descMontoEl = tramoEl.querySelector('.js-descuento-monto');
            if (descMontoEl) {
                descMontoEl.textContent = `- ${formatoARS(descuentoMonto)}`;
            }

            const subtotalEl = tramoEl.querySelector('.js-subtotal-tramo');
            if (subtotalEl) {
                subtotalEl.textContent = formatoARS(subtotalConDescuento);
            }
        });

        if (totalEl) {
            totalEl.textContent = formatoARS(totalGeneral);
        }
    }

    function validarYActualizar() {
        if (disponibles <= 0) {
            hiddenInput.value = '0';
            mostrarError('No hay asientos disponibles para realizar la reserva.');
            return false;
        }

        const cant = parseInt(select.value, 10);
        if (Number.isNaN(cant) || cant < 1) {
            hiddenInput.value = '1';
            mostrarError('Seleccioná al menos 1 pasajero.');
            return false;
        }

        if (cant > disponibles) {
            hiddenInput.value = String(disponibles);
            mostrarError(`Solo hay ${disponibles} asiento${disponibles === 1 ? '' : 's'} disponible${disponibles === 1 ? '' : 's'}.`);
            return false;
        }

        if (cant > maxPermitido) {
            hiddenInput.value = String(maxPermitido);
            mostrarError(`El máximo permitido por reserva es de ${maxPermitido} pasajeros.`);
            return false;
        }

        hiddenInput.value = String(cant);
        limpiarError();
        recalcularResumen(cant);
        return true;
    }

    select.addEventListener('change', validarYActualizar);

    form.addEventListener('submit', function (e) {
        if (!validarYActualizar()) {
            e.preventDefault();
            select.focus();
        }
    });

    validarYActualizar();
})();
</script>
</body>
</html>