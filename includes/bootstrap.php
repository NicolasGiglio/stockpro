<?php
/**
 * Punto de arranque común: configuración, sesión segura y helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

/** Escapa texto para salida HTML (previene XSS). */
function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/** Formatea un importe como moneda. */
function dinero(float|string $valor): string
{
    return '$ ' . number_format((float) $valor, 2, ',', '.');
}

function redirigir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/* ---------------- Autenticación ---------------- */

function usuarioActual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function requerirLogin(): void
{
    if (!usuarioActual()) {
        redirigir('login.php');
    }
}

function esAdmin(): bool
{
    return (usuarioActual()['rol'] ?? '') === 'admin';
}

/* ---------------- CSRF ---------------- */

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

function verificarCsrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Token CSRF inválido. Recargá la página e intentá de nuevo.');
    }
}

/* ---------------- Mensajes flash ---------------- */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtenerFlashes(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}
