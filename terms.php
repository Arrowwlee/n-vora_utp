<?php
require_once __DIR__ . '/auth.php';

if (!is_nevora_admin()) {
    header('Location: ' . nevora_base_path() . 'login.php');
    exit;
}

if (has_accepted_nevora_terms()) {
    header('Location: ' . nevora_base_path() . 'nevora.php');
    exit;
}

$error = '';
$csrf = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
    } elseif (($_POST['accept_terms'] ?? '') !== '1') {
        http_response_code(422);
        $error = 'Marca la casilla de aceptación para continuar.';
    } else {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO nevora_terms_acceptances (admin_id, terms_version)
                 VALUES (?, ?)'
            );
            $statement->execute([(int) current_user()['id'], NEVORA_TERMS_VERSION]);
            $_SESSION['nevora_terms_version'] = NEVORA_TERMS_VERSION;
            header('Location: ' . nevora_base_path() . 'nevora.php');
            exit;
        } catch (PDOException $exception) {
            error_log('NÉVORA: no fue posible registrar la aceptación de términos. ' . $exception->getMessage());
            http_response_code(503);
            $error = 'No fue posible guardar tu aceptación. Inténtalo nuevamente o contacta al administrador.';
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
<title>Términos y condiciones | NÉVORA</title>
<link rel="stylesheet" href="style.css?v=20261129">
</head>
<body class="terms-body">
<main class="terms-shell">
    <section class="terms-card" role="dialog" aria-modal="true" aria-labelledby="terms-title" aria-describedby="terms-intro">
        <header class="terms-header">
            <img class="terms-logo" src="img/logonevora.jpeg" alt="Logotipo de NÉVORA">
            <p class="terms-eyebrow">ACCESO ADMINISTRATIVO</p>
            <h1 id="terms-title">Términos y condiciones de NÉVORA</h1>
            <p id="terms-intro">Bienvenido a NÉVORA. Antes de continuar, ten en cuenta las siguientes condiciones:</p>
        </header>

        <div class="terms-content" tabindex="0" aria-label="Contenido completo de los términos y condiciones">
            <ol>
                <li><strong>Uso autorizado:</strong> La herramienta es exclusiva para el personal administrativo autorizado.</li>
                <li><strong>Archivos permitidos:</strong> Solo puedes analizar archivos propios o autorizados, de hasta 14 MB y en formatos compatibles.</li>
                <li><strong>Privacidad:</strong> Evita cargar documentos con información personal, contraseñas o datos confidenciales.</li>
                <li><strong>Resultados:</strong> NÉVORA identifica posibles riesgos mediante distintas comprobaciones de seguridad. Sus resultados sirven como apoyo preventivo.</li>
                <li><strong>Uso responsable:</strong> No está permitido utilizar la herramienta para acceder a información ajena o realizar actividades indebidas.</li>
                <li><strong>Historial:</strong> Los resultados de los análisis pueden guardarse para su posterior consulta.</li>
            </ol>
        </div>

        <?php if ($error !== ''): ?>
            <p class="terms-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form class="terms-form" method="post" action="terms.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <label class="terms-consent" for="acceptTerms">
                <input id="acceptTerms" name="accept_terms" type="checkbox" value="1" required autofocus>
                <span>He leído y acepto los términos y condiciones.</span>
            </label>
            <p class="terms-confirmation">Al aceptar, confirmas que has leído estas condiciones y te comprometes a utilizar NÉVORA de manera responsable.</p>
            <div class="terms-actions">
                <button class="button button-primary" id="acceptTermsButton" type="submit" disabled>Aceptar y continuar</button>
            </div>
        </form>
        <form class="terms-logout-form" method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <button class="terms-reject" type="submit">No aceptar y cerrar sesión</button>
        </form>
        <p class="terms-footer">© 2026 NÉVORA. Proyecto académico · Universidad Tecnológica de Panamá — Centro Regional de Panamá Oeste.</p>
    </section>
</main>
<script src="nevora/assets/terms.js?v=20261129" defer></script>
</body>
</html>
