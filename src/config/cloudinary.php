<?php

$envFile = __DIR__ . '/../../.env';
$env = is_file($envFile) ? parse_ini_file($envFile) : [];

if (!is_array($env)) {
    $env = [];
}

return [
    'cloud_name' => getenv('CLOUDINARY_CLOUD_NAME') ?: ($env['CLOUDINARY_CLOUD_NAME'] ?? ''),
    'api_key'    => getenv('CLOUDINARY_API_KEY') ?: ($env['CLOUDINARY_API_KEY'] ?? ''),
    'api_secret' => getenv('CLOUDINARY_API_SECRET') ?: ($env['CLOUDINARY_API_SECRET'] ?? ''),
];

?>