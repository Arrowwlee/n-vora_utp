<?php
require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('La sesión del formulario venció. Recarga la página e inténtalo nuevamente.');
}

destroy_nevora_session();
header('Location: login.php');
exit;
