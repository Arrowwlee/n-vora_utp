<?php
$privateEnvPath = getenv('NEVORA_PHP_ENV_FILE') ?: 'C:\\nevora\\nevora_backend\\.env';
$privateEnv = is_readable($privateEnvPath)
    ? (parse_ini_file($privateEnvPath, false, INI_SCANNER_RAW) ?: [])
    : [];

function setting(string $name, array $privateEnv, string $default = ''): string
{
    $value = getenv($name);
    if ($value !== false && $value !== '') {
        return $value;
    }

    return isset($privateEnv[$name]) ? (string) $privateEnv[$name] : $default;
}

$host = setting('VIRTUAL_UTP_DB_HOST', $privateEnv, 'localhost');
$db = setting('VIRTUAL_UTP_DB_NAME', $privateEnv, 'virtual_utp_db');
$user = setting('VIRTUAL_UTP_DB_USER', $privateEnv, 'root');
$pass = setting('VIRTUAL_UTP_DB_PASS', $privateEnv);
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Virtual UTP: conexión MySQL fallida: ' . $e->getMessage());
    if (strpos(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/nevora/api/') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(503);
        exit(json_encode([
            'ok' => false,
            'error' => 'La base de datos no está disponible. Inicia MySQL e inténtalo nuevamente.',
        ], JSON_UNESCAPED_UNICODE));
    }
    exit('No se pudo conectar con MySQL. Verifica que MySQL esté iniciado y que la base de datos exista.');
}

define('NEVORA_SERVICE_URL', rtrim(setting('NEVORA_SERVICE_URL', $privateEnv, 'http://127.0.0.1:5001'), '/'));
define('NEVORA_SERVICE_TOKEN', setting('NEVORA_SERVICE_TOKEN', $privateEnv));
define('NEVORA_MAX_FILE_BYTES', (int) setting('NEVORA_MAX_FILE_BYTES', $privateEnv, '14680064'));
define('NEVORA_CONNECT_TIMEOUT', (int) setting('NEVORA_CONNECT_TIMEOUT', $privateEnv, '3'));
define('NEVORA_TIMEOUT', (int) setting('NEVORA_TIMEOUT', $privateEnv, '300'));
