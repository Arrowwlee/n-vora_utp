<?php
require_once dirname(__DIR__, 2) . '/auth.php';
require_nevora_admin();

$analysisId = $_GET['analysis_id'] ?? '';
if (!is_string($analysisId) || !preg_match('/^[a-f0-9]{24}$/', $analysisId)) {
    http_response_code(400);
    exit('Identificador de informe inválido.');
}

$user = current_user();
$stmt = $GLOBALS['pdo']->prepare(
    'SELECT id FROM nevora_analyses WHERE report_id = ? AND username = ? LIMIT 1'
);
$stmt->execute([$analysisId, $user['username'] ?? '']);
if (!$stmt->fetch()) {
    http_response_code(404);
    exit('Informe no encontrado o no autorizado.');
}

if (NEVORA_SERVICE_TOKEN === '' || !function_exists('curl_init')) {
    http_response_code(503);
    exit('El servicio de informes no está configurado.');
}

$ch = curl_init(NEVORA_SERVICE_URL . '/api/v1/reports/' . rawurlencode($analysisId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . NEVORA_SERVICE_TOKEN],
    CURLOPT_CONNECTTIMEOUT => NEVORA_CONNECT_TIMEOUT,
    CURLOPT_TIMEOUT => NEVORA_TIMEOUT,
]);
$body = curl_exec($ch);
$error = curl_error($ch);
$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'application/pdf';
curl_close($ch);

if ($body === false) {
    http_response_code(502);
    exit('No fue posible descargar el informe: ' . $error);
}

if ($status < 200 || $status >= 300) {
    http_response_code($status >= 400 ? $status : 502);
    exit('NÉVORA no pudo entregar el informe.');
}

header('Content-Type: ' . $contentType);
header('Content-Disposition: attachment; filename="nevora_' . $analysisId . '.pdf"');
echo $body;
