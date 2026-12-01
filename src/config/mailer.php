<?php

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Lee la configuración de correo desde el .env (si existe) y deja que las
 * variables de entorno reales tengan prioridad (Docker, Render, pruebas locales).
 */
function configuracionCorreo(): array {
    $envPath = __DIR__ . '/../../.env';
    $env = is_readable($envPath) ? parse_ini_file($envPath) : [];

    if (!is_array($env)) {
        $env = [];
    }

    $claves = [
        'BREVO_API_KEY',
        'MAIL_HOST', 'MAIL_USER', 'MAIL_PASS', 'MAIL_PORT',
        'MAIL_FROM', 'MAIL_FROM_NAME', 'MAIL_ENCRYPTION', 'MAIL_TIMEOUT',
        'MAIL_REPLY_TO', 'MAIL_CONTACT_TO', 'MAIL_HOSTNAME',
        'MAIL_DKIM_DOMAIN', 'MAIL_DKIM_SELECTOR', 'MAIL_DKIM_PRIVATE_KEY',
        'MAIL_DKIM_PASSPHRASE',
    ];

    foreach ($claves as $clave) {
        $valor = getenv($clave);
        if ($valor !== false && $valor !== '') {
            $env[$clave] = $valor;
        }
    }

    return $env;
}

/**
 * Envía un correo por la API HTTPS de Brevo (puerto 443).
 * Se usa automáticamente cuando BREVO_API_KEY está configurada (ej. Render Free,
 * que bloquea puertos SMTP salientes 25/465/587).
 */
function enviarPorBrevoApi(
    array $destinatarios,
    string $asunto,
    string $cuerpoHtml,
    string $cuerpoTexto,
    ?string $responderA = null
): void {
    $env = configuracionCorreo();

    $apiKey = trim((string)($env['BREVO_API_KEY'] ?? ''));
    if ($apiKey === '') {
        throw new Exception('Falta la configuración BREVO_API_KEY.');
    }

    $remitente = trim((string)($env['MAIL_FROM'] ?? ''));
    if ($remitente === '' || !filter_var($remitente, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Falta la configuración MAIL_FROM válida para enviar con Brevo.');
    }

    $nombreRemitente = trim((string)($env['MAIL_FROM_NAME'] ?? '')) ?: 'Volaré';
    $timeout = isset($env['MAIL_TIMEOUT']) ? max(1, (int)$env['MAIL_TIMEOUT']) : 10;

    $payload = [
        'sender' => [
            'name'  => $nombreRemitente,
            'email' => $remitente,
        ],
        'to' => array_map(
            static fn(string $dir): array => ['email' => $dir],
            $destinatarios
        ),
        'subject'     => $asunto,
        'htmlContent' => $cuerpoHtml,
        'textContent' => $cuerpoTexto !== '' ? $cuerpoTexto : $asunto,
    ];

    $replyTo = ($responderA !== null && filter_var($responderA, FILTER_VALIDATE_EMAIL))
        ? $responderA
        : trim((string)($env['MAIL_REPLY_TO'] ?? ''));

    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $payload['replyTo'] = ['email' => $replyTo];
    }

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($jsonPayload === false) {
        throw new Exception('No se pudo serializar el correo para Brevo API.');
    }

    if (!function_exists('curl_init')) {
        throw new Exception('La extensión cURL de PHP no está disponible para enviar por Brevo API.');
    }

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => $jsonPayload,
    ]);

    $respuesta = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respuesta === false) {
        throw new Exception('Error de red al conectar con Brevo API: ' . $curlError);
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $detalle = is_string($respuesta) ? trim($respuesta) : '';
        if (strlen($detalle) > 300) {
            $detalle = substr($detalle, 0, 300) . '...';
        }
        throw new Exception("Brevo API respondió HTTP {$httpCode}" . ($detalle !== '' ? ": {$detalle}" : ''));
    }
}

function crearMailer(): PHPMailer {
    $env = configuracionCorreo();

    foreach (['MAIL_HOST', 'MAIL_USER', 'MAIL_PASS', 'MAIL_PORT', 'MAIL_FROM'] as $clave) {
        if (!isset($env[$clave]) || trim((string)$env[$clave]) === '') {
            throw new Exception("Falta la configuración {$clave} en el archivo .env.");
        }
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $env['MAIL_HOST'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $env['MAIL_USER'];
    $mail->Password   = $env['MAIL_PASS'];
    $mail->Port       = (int)$env['MAIL_PORT'];
    $mail->Timeout    = isset($env['MAIL_TIMEOUT']) ? max(1, (int)$env['MAIL_TIMEOUT']) : 10;
    $mail->CharSet    = 'UTF-8';

    $encriptacion = strtolower(trim((string)($env['MAIL_ENCRYPTION'] ?? 'starttls')));
    $mail->SMTPSecure = match ($encriptacion) {
        'ssl', 'smtps'       => PHPMailer::ENCRYPTION_SMTPS,
        'none', 'false', '0' => '',
        default              => PHPMailer::ENCRYPTION_STARTTLS,
    };

    $remitente = trim((string)$env['MAIL_FROM']);
    $nombreRemitente = trim((string)($env['MAIL_FROM_NAME'] ?? '')) ?: 'Volaré';

    $mail->setFrom($remitente, $nombreRemitente);

    // El envelope sender explícito mejora la entregabilidad y evita que el
    // servidor SMTP use una dirección inventada para los rebotes.
    $mail->Sender = $remitente;

    // Reply-To: configurable; si no se define, responde al remitente.
    $responderA = trim((string)($env['MAIL_REPLY_TO'] ?? ''));
    if ($responderA === '') {
        $responderA = $remitente;
    }
    if (filter_var($responderA, FILTER_VALIDATE_EMAIL)) {
        $mail->addReplyTo($responderA, $nombreRemitente);
    }

    // Nombre usado en el saludo HELO/EHLO. Si no se configura, PHPMailer usa
    // el hostname del servidor, que suele ser el valor correcto.
    $hostname = trim((string)($env['MAIL_HOSTNAME'] ?? ''));
    if ($hostname !== '') {
        $mail->Hostname = $hostname;
    }

    // DKIM es opcional: si no hay claves configuradas, el envío sigue igual.
    $dkimDominio   = trim((string)($env['MAIL_DKIM_DOMAIN'] ?? ''));
    $dkimSelector  = trim((string)($env['MAIL_DKIM_SELECTOR'] ?? ''));
    $dkimClave     = trim((string)($env['MAIL_DKIM_PRIVATE_KEY'] ?? ''));

    if ($dkimDominio !== '' && $dkimSelector !== '' && $dkimClave !== '') {
        if (is_readable($dkimClave)) {
            $mail->DKIM_domain   = $dkimDominio;
            $mail->DKIM_selector = $dkimSelector;
            $mail->DKIM_private  = $dkimClave;
            $mail->DKIM_identity = $remitente;

            $passphrase = (string)($env['MAIL_DKIM_PASSPHRASE'] ?? '');
            if ($passphrase !== '') {
                $mail->DKIM_passphrase = $passphrase;
            }
        } else {
            error_log('DKIM configurado pero la clave privada no es legible: ' . $dkimClave);
        }
    }

    return $mail;
}

/**
 * Buzón que recibe los mensajes del formulario de contacto.
 * Usa MAIL_CONTACT_TO y, si no está definido, cae en MAIL_FROM.
 */
function destinoContactoCorreo(): string {
    try {
        $env = configuracionCorreo();
    } catch (Throwable $e) {
        return '';
    }

    $destino = trim((string)($env['MAIL_CONTACT_TO'] ?? ''));
    if ($destino === '') {
        $destino = trim((string)($env['MAIL_FROM'] ?? ''));
    }

    // Puede contener varias direcciones separadas por coma.
    $validas = [];
    foreach (explode(',', $destino) as $direccion) {
        $direccion = trim($direccion);
        if ($direccion !== '' && filter_var($direccion, FILTER_VALIDATE_EMAIL)) {
            $validas[] = $direccion;
        }
    }

    return implode(',', $validas);
}
