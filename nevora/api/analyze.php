<?php
ini_set('display_errors', '0');
ob_start();
set_time_limit(300);

require_once dirname(__DIR__, 2) . '/auth.php';
require_nevora_admin();
$user = current_user();

header('Content-Type: application/json; charset=utf-8');

function nevora_error(string $message, int $status): never
{
    ob_clean();
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    nevora_error('Método no permitido.', 405);
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    nevora_error('Token CSRF inválido.', 403);
}

if (NEVORA_SERVICE_TOKEN === '') {
    nevora_error('El servicio NÉVORA no está configurado.', 503);
}

if (!function_exists('curl_init')) {
    nevora_error('La extensión cURL de PHP no está disponible.', 503);
}

$upload = $_FILES['sample'] ?? null;
if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    nevora_error('No se recibió un archivo válido.', 400);
}

if (!is_uploaded_file($upload['tmp_name'])) {
    nevora_error('El archivo recibido no es una carga válida.', 400);
}

$size = (int) ($upload['size'] ?? 0);
if ($size < 1 || $size > NEVORA_MAX_FILE_BYTES) {
    nevora_error('El archivo supera el límite permitido o está vacío.', 413);
}

$name = basename((string) ($upload['name'] ?? 'archivo'));
$mime = 'application/octet-stream';
$extensionMimes = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'odt' => 'application/vnd.oasis.opendocument.text',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'odp' => 'application/vnd.oasis.opendocument.presentation',
    'rtf' => 'application/rtf',
    'txt' => 'text/plain',
    'csv' => 'text/csv',
    'json' => 'application/json',
    'xml' => 'application/xml',
    'html' => 'text/html',
    'htm' => 'text/html',
    'js' => 'text/javascript',
    'py' => 'text/x-python',
    'php' => 'application/x-httpd-php',
    'zip' => 'application/zip',
    'rar' => 'application/vnd.rar',
    '7z' => 'application/x-7z-compressed',
    'tar' => 'application/x-tar',
    'gz' => 'application/gzip',
    'bz2' => 'application/x-bzip2',
    'xz' => 'application/x-xz',
    'iso' => 'application/x-iso9660-image',
    'exe' => 'application/vnd.microsoft.portable-executable',
    'dll' => 'application/vnd.microsoft.portable-executable',
    'apk' => 'application/vnd.android.package-archive',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'bmp' => 'image/bmp',
    'webp' => 'image/webp',
    'tif' => 'image/tiff',
    'tiff' => 'image/tiff',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
    'mp3' => 'audio/mpeg',
    'wav' => 'audio/wav',
    'ogg' => 'audio/ogg',
    'flac' => 'audio/flac',
    'mp4' => 'video/mp4',
    'mpeg' => 'video/mpeg',
    'mov' => 'video/quicktime',
    'avi' => 'video/x-msvideo',
    'webm' => 'video/webm',
];
$extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$allowedExtensions = [
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
    'rtf', 'txt', 'csv', 'json', 'xml', 'html', 'htm', 'js', 'py', 'php',
    'zip', 'rar', '7z', 'tar', 'gz', 'bz2', 'xz', 'iso', 'jpg', 'jpeg',
    'png', 'gif', 'bmp', 'webp', 'tif', 'tiff', 'svg', 'ico', 'mp3', 'wav',
    'ogg', 'flac', 'mp4', 'mpeg', 'mov', 'avi', 'webm', 'exe', 'dll', 'apk',
];
if (!in_array($extension, $allowedExtensions, true)) {
    nevora_error('La extensión del archivo no está permitida.', 415);
}
$mime = $extensionMimes[$extension] ?? $mime;

$allowedTypes = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.oasis.opendocument.text',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.oasis.opendocument.spreadsheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/vnd.oasis.opendocument.presentation',
    'application/rtf',
    'text/rtf',
    'text/plain',
    'text/csv',
    'application/csv',
    'text/tab-separated-values',
    'application/json',
    'application/xml',
    'text/xml',
    'text/html',
    'text/javascript',
    'application/javascript',
    'text/x-python',
    'text/x-shellscript',
    'application/x-httpd-php',
    'application/zip',
    'application/x-zip-compressed',
    'application/x-rar-compressed',
    'application/x-7z-compressed',
    'application/vnd.rar',
    'application/gzip',
    'application/x-gzip',
    'application/x-tar',
    'application/x-bzip',
    'application/x-bzip2',
    'application/x-xz',
    'application/x-iso9660-image',
    'application/vnd.microsoft.portable-executable',
    'application/x-dosexec',
    'application/x-elf',
    'application/vnd.android.package-archive',
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/bmp',
    'image/webp',
    'image/tiff',
    'image/svg+xml',
    'image/x-icon',
    'audio/mpeg',
    'audio/wav',
    'audio/x-wav',
    'audio/ogg',
    'audio/flac',
    'video/mp4',
    'video/mpeg',
    'video/quicktime',
    'video/x-msvideo',
    'video/webm',
];
if (!in_array($mime, $allowedTypes, true)) {
    nevora_error('Tipo de archivo no permitido.', 415);
}

$curlFile = new CURLFile($upload['tmp_name'], $mime, $name);
$body = false;
$curlError = '';
$curlErrno = 0;
$status = 0;

for ($attempt = 1; $attempt <= 2; $attempt++) {
    if (!is_readable($upload['tmp_name'])) {
        break;
    }
    $attemptCurlFile = new CURLFile($upload['tmp_name'], $mime, $name);
    $ch = curl_init(NEVORA_SERVICE_URL . '/api/v1/analyze');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ['file' => $attemptCurlFile],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . NEVORA_SERVICE_TOKEN],
        CURLOPT_CONNECTTIMEOUT => NEVORA_CONNECT_TIMEOUT,
        CURLOPT_TIMEOUT => NEVORA_TIMEOUT,
        CURLOPT_FAILONERROR => false,
        CURLOPT_HEADER => false,
    ]);
    $body = curl_exec($ch);
    $curlError = curl_error($ch);
    $curlErrno = (int) curl_errno($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body !== false || $attempt === 2) {
        break;
    }

    usleep(250000);
}

if ($body === false) {
    error_log('NÉVORA: cURL falló. errno=' . $curlErrno . ', detalle=' . $curlError);
    nevora_error('No fue posible comunicarse con el servicio NÉVORA: ' . $curlError . ' (cURL ' . $curlErrno . ').', 502);
}

$data = json_decode($body, true);
if (!is_array($data)) {
    nevora_error('NÉVORA devolvió una respuesta inválida.', 502);
}

if ($status < 200 || $status >= 300) {
    http_response_code($status >= 400 ? $status : 502);
    echo json_encode([
        'ok' => false,
        'error' => $data['error'] ?? 'NÉVORA no pudo analizar el archivo.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$data['ok'] = true;

$engines = $data['engines'] ?? [];
$clamavStatus = $engines['clamav']['status'] ?? null;
$yaraStatus = $engines['yara']['status'] ?? null;
$staticStatus = $engines['static_analysis']['status'] ?? 'completed';
$fileData = $data['file'] ?? [];
$sha256 = is_string($fileData['sha256'] ?? null) && preg_match('/^[a-f0-9]{64}$/i', $fileData['sha256'])
    ? strtolower($fileData['sha256'])
    : null;

try {
    $resultJson = json_encode($data, JSON_UNESCAPED_UNICODE);
    $stmt = $GLOBALS['pdo']->prepare(
        'INSERT INTO nevora_analyses
            (user_id, username, original_filename, sha256, risk_level, report_id,
             clamav_status, yara_status, static_status, result_json)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        null,
        $user['username'] ?? '',
        $name,
        $sha256,
        $data['risk_level'] ?? null,
        $data['analysis_id'] ?? null,
        $clamavStatus,
        $yaraStatus,
        $staticStatus,
        $resultJson ?: '{}',
    ]);
} catch (PDOException $e) {
    error_log('NÉVORA: no se pudo guardar el historial: ' . $e->getMessage());
    $reportId = (string) ($data['analysis_id'] ?? '');
    if (preg_match('/^[a-f0-9]{24}$/', $reportId) && function_exists('curl_init')) {
        $cleanup = curl_init(NEVORA_SERVICE_URL . '/api/v1/reports/' . rawurlencode($reportId));
        curl_setopt_array($cleanup, [
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . NEVORA_SERVICE_TOKEN],
            CURLOPT_CONNECTTIMEOUT => NEVORA_CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => 10,
        ]);
        $cleanupBody = curl_exec($cleanup);
        $cleanupStatus = (int) curl_getinfo($cleanup, CURLINFO_HTTP_CODE);
        if ($cleanupBody === false || $cleanupStatus < 200 || $cleanupStatus >= 300) {
            error_log('NÉVORA: no se pudo limpiar el informe no registrado: HTTP ' . $cleanupStatus);
        }
        curl_close($cleanup);
    }
    nevora_error('El análisis terminó, pero no se pudo guardar su historial. Revisa la base de datos e inténtalo nuevamente.', 503);
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);
