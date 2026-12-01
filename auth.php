<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';

const NEVORA_TERMS_VERSION = '1.0';

function nevora_base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $directory = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $directory = preg_replace('~/nevora(?:/api)?$~', '', $directory) ?? $directory;
    return ($directory === '' ? '' : $directory) . '/';
}

function require_login(): void
{
    if (!is_nevora_admin()) {
        header('Location: ' . nevora_base_path() . 'login.php');
        exit;
    }
}

function current_user(): array
{
    return $_SESSION['user'] ?? [];
}

function is_nevora_admin(?array $user = null): bool
{
    $user = $user ?? current_user();
    return ($user['auth_source'] ?? '') === 'nevora_admins'
        && ($user['role'] ?? '') === 'admin'
        && (int) ($user['id'] ?? 0) > 0;
}

function require_nevora_admin(): void
{
    $isApi = strpos(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/nevora/api/') !== false;
    if (!is_nevora_admin()) {
        if ($isApi) {
            http_response_code(empty($_SESSION['user']) ? 401 : 403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => empty($_SESSION['user'])
                    ? 'Inicia sesión con una cuenta administrativa.'
                    : 'No tienes permisos administrativos para usar NÉVORA.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        require_login();
        return;
    }

    if (!has_accepted_nevora_terms()) {
        if ($isApi) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => 'Debes aceptar los términos y condiciones para usar NÉVORA.',
                'code' => 'terms_acceptance_required',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        header('Location: ' . nevora_base_path() . 'terms.php');
        exit;
    }
}

function has_accepted_nevora_terms(): bool
{
    $acceptedVersion = $_SESSION['nevora_terms_version'] ?? null;

    return is_nevora_admin()
        && is_string($acceptedVersion)
        && hash_equals(NEVORA_TERMS_VERSION, $acceptedVersion);
}
