<?php
require_once dirname(__DIR__, 2) . '/auth.php';
require_nevora_admin();

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('curl_init') || NEVORA_SERVICE_TOKEN === '') {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'status' => 'not_configured',
        'error' => 'El servicio de análisis no está configurado.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$ch = curl_init(NEVORA_SERVICE_URL . '/health');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . NEVORA_SERVICE_TOKEN],
    CURLOPT_CONNECTTIMEOUT => NEVORA_CONNECT_TIMEOUT,
    CURLOPT_TIMEOUT => 5,
]);
$body = curl_exec($ch);
$error = curl_error($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$available = $body !== false && $code >= 200 && $code < 300;
if (!$available) {
    http_response_code(503);
}
echo json_encode([
    'ok' => $available,
    'status' => $available ? 'available' : 'unavailable',
    'error' => $available ? null : 'El backend Flask no responde. ' . $error,
], JSON_UNESCAPED_UNICODE);
