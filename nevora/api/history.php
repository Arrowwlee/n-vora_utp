<?php
require_once dirname(__DIR__, 2) . '/auth.php';
require_nevora_admin();

header('Content-Type: application/json; charset=utf-8');

function history_error(string $message, int $status): never
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

$user = current_user();
$username = (string) ($user['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $GLOBALS['pdo']->prepare(
            "SELECT id, original_filename, sha256, risk_level, report_id,
                    clamav_status, yara_status, static_status, result_json, created_at,
                    CASE
                        WHEN clamav_status IN ('clean', 'infected')
                         AND yara_status IN ('clean', 'detections')
                         AND static_status = 'completed'
                        THEN 'complete'
                        ELSE 'incomplete'
                    END AS analysis_status
             FROM nevora_analyses
             WHERE username = ?
             ORDER BY created_at DESC
             LIMIT 100"
        );
        $stmt->execute([$username]);
        echo json_encode(['ok' => true, 'records' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $exception) {
        error_log('NÉVORA: no se pudo consultar el historial: ' . $exception->getMessage());
        history_error('No fue posible consultar el historial. Verifica la base de datos.', 503);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    history_error('Método no permitido.', 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!verify_csrf($input['csrf_token'] ?? null)) {
    error_log('NÉVORA: CSRF rechazado. recibido='
        . strlen((string) ($input['csrf_token'] ?? ''))
        . ', sesión=' . strlen((string) ($_SESSION['csrf_token'] ?? '')));
    history_error('Token CSRF inválido.', 403);
}

$period = $input['period'] ?? null;
$recordId = isset($input['id']) ? (int) $input['id'] : 0;

if ($recordId > 0) {
    $stmt = $GLOBALS['pdo']->prepare(
        'SELECT id, report_id FROM nevora_analyses WHERE id = ? AND username = ? LIMIT 1'
    );
    $stmt->execute([$recordId, $username]);
    $record = $stmt->fetch();
    if (!$record) {
        history_error('Registro no encontrado o no autorizado.', 404);
    }
    $ids = [$record];
} elseif (is_string($period) && in_array($period, ['7', '30', '90'], true)) {
    $days = (int) $period;
    $stmt = $GLOBALS['pdo']->prepare(
        'SELECT id, report_id FROM nevora_analyses
         WHERE username = ? AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)'
    );
    $stmt->execute([$username, $days]);
    $ids = $stmt->fetchAll();
} else {
    history_error('Debes indicar un registro o un período válido.', 400);
}

foreach ($ids as $record) {
    $reportId = (string) ($record['report_id'] ?? '');
    if (preg_match('/^[a-f0-9]{24}$/', $reportId)) {
        $ch = curl_init(NEVORA_SERVICE_URL . '/api/v1/reports/' . rawurlencode($reportId));
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . NEVORA_SERVICE_TOKEN],
            CURLOPT_CONNECTTIMEOUT => NEVORA_CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => NEVORA_TIMEOUT,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false || $status < 200 || $status >= 300) {
            error_log('NÉVORA: no se pudo eliminar informe ' . $reportId . ': ' . $error . ' (HTTP ' . $status . ').');
            history_error('No fue posible eliminar el informe asociado; el registro se conservó.', 502);
        }
    }

    $stmt = $GLOBALS['pdo']->prepare(
        'DELETE FROM nevora_analyses WHERE id = ? AND username = ?'
    );
    $stmt->execute([(int) $record['id'], $username]);
}

echo json_encode(['ok' => true, 'deleted' => count($ids)], JSON_UNESCAPED_UNICODE);
