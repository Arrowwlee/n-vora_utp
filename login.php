<?php
require_once __DIR__ . '/auth.php';

if (is_nevora_admin()) {
    $destination = has_accepted_nevora_terms() ? 'nevora.php' : 'terms.php';
    header('Location: ' . nevora_base_path() . $destination);
    exit;
}

$error = '';
$setupMessage = 'El acceso está reservado al personal administrativo autorizado. La primera cuenta se crea desde la consola del servidor.';
$csrf = csrf_token();
$setupUnavailable = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, username, full_name, password_hash
                 FROM nevora_admins
                 WHERE username = ? AND active = 1
                 LIMIT 1'
            );
            $stmt->execute([$username]);
            $admin = $stmt->fetch();
        } catch (PDOException $exception) {
            error_log('NÉVORA: no fue posible consultar administradores. ' . $exception->getMessage());
            $admin = false;
            $setupUnavailable = true;
            $setupMessage = 'La cuenta administrativa aún no está inicializada. Ejecuta el procedimiento privado indicado en README.md.';
        }

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            unset($admin['password_hash']);
            $admin['role'] = 'admin';
            $admin['auth_source'] = 'nevora_admins';
            $_SESSION['user'] = $admin;
            unset($_SESSION['nevora_terms_version']);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ' . nevora_base_path() . 'terms.php');
            exit;
        }

        if (!$setupUnavailable) {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#681C63">
<title>Acceso administrativo | NÉVORA</title>
<link rel="stylesheet" href="style.css?v=20261127">
</head>
<body class="login-body">
<main class="login-shell">
    <section class="login-card" aria-labelledby="login-title">
        <img class="login-logo" src="img/logonevora.jpeg" alt="Logotipo de NÉVORA">
        <p class="login-eyebrow">PROTOTIPO ACADÉMICO INDEPENDIENTE</p>
        <h1 id="login-title">Acceso administrativo</h1>
        <p class="login-intro">La seguridad comienza antes de abrir.</p>
        <?php if ($error !== ''): ?>
            <p class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="login.php" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" autocomplete="username" required autofocus>
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit" class="button button-primary login-submit">Iniciar sesión</button>
        </form>
        <p class="login-note"><?= htmlspecialchars($setupMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="login-footer">© 2026 NÉVORA · Universidad Tecnológica de Panamá — Centro Regional de Panamá Oeste</p>
    </section>
</main>
<div class="desktop-only-notice" role="status">NÉVORA está optimizada para computadoras de escritorio y laptops.</div>
</body>
</html>
