<?php
// Sessão, login e proteção CSRF
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
]);
session_start();

function logado(): bool
{
    return !empty($_SESSION['usuario']);
}

function exigirLogin(): void
{
    if (!logado()) {
        header('Location: login.php');
        exit;
    }
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

function validarCsrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Sessão expirada. Volte e recarregue a página.');
    }
}
