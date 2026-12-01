<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config.php';

$username = 'nevora.admin';
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--username=')) {
        $username = trim(substr($argument, strlen('--username=')));
    }
}

$password = getenv('NEVORA_ADMIN_PASSWORD') ?: '';
if (!preg_match('/^[a-zA-Z0-9._-]{3,64}$/', $username)) {
    fwrite(STDERR, "El usuario debe tener entre 3 y 64 caracteres alfanuméricos, punto, guion o guion bajo.\n");
    exit(2);
}
if (strlen($password) < 12 || strlen($password) > 1024) {
    fwrite(STDERR, "Define NEVORA_ADMIN_PASSWORD en el proceso actual con una contraseña de 12 a 1024 caracteres.\n");
    exit(2);
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS nevora_admins (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        username VARCHAR(64) NOT NULL,
        full_name VARCHAR(191) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_nevora_admins_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$statement = $pdo->prepare(
    'INSERT INTO nevora_admins (username, full_name, password_hash, active)
     VALUES (?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash), active = 1'
);
$statement->execute([$username, 'Administración NÉVORA', $passwordHash]);
fwrite(STDOUT, "Cuenta administrativa inicializada: " . $username . "\n");
fwrite(STDOUT, "La contraseña no se muestra ni se guarda en este proyecto.\n");
