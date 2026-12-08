<?php
/**
 * Funciones auxiliares disponibles en controladores y vistas.
 */

/** Escapa texto para imprimirlo de forma segura en HTML. */
function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Construye una URL interna: url('faceta', 'editar', ['idfaceta' => 3]). */
function url(string $controlador, string $accion = 'index', array $parametros = []): string
{
    return 'index.php?' . http_build_query(array_merge(['c' => $controlador, 'a' => $accion], $parametros));
}

/** Token CSRF de la sesión. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto con el token CSRF para incluir en cada formulario POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Valor de un campo del registro, ya escapado. */
function old(array $registro, string $campo): string
{
    return e($registro[$campo] ?? '');
}

/** Devuelve 'selected' si los valores coinciden (para <select>). */
function selected($a, $b): string
{
    return ((string)$a === (string)$b) ? 'selected' : '';
}
