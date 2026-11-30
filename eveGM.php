<?php

declare(strict_types=1);

require_once __DIR__ . '/DataAccessObject/GrupoDao.php';
require_once __DIR__ . '/Controllers/eveBiz.php';

date_default_timezone_set('America/Lima');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$event = $method === 'POST' ? ($_POST['evento'] ?? '') : ($_GET['evento'] ?? 'main');

$routes = [
    'main' => ['GET', 'main'],
    'getPeriodos' => ['GET', 'getPeriodos'],
    'getGrupos' => ['GET', 'getGrupos'],
    'CrearGrupo' => ['POST', 'CrearGrupo'],
    'ModificarGrupo' => ['POST', 'modificarGrupo'],
    'EliminarGrupo' => ['POST', 'eliminarGrupo'],
];

$route = is_string($event) ? ($routes[$event] ?? null) : null;
if ($route === null) {
    EveBiz::json(['ok' => false, 'mensaje' => 'Acción desconocida.'], 404);
    return;
}
if ($method !== $route[0]) {
    header('Allow: ' . $route[0]);
    EveBiz::json(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
    return;
}

try {
    if ($event === 'main' || $method === 'POST') {
        session_name('CU_GRUPO_DEMO');
        session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
    }
    $controller = new EveBiz(new GrupoDao());
    $controller->{$route[1]}();
} catch (Throwable $error) {
    error_log($error->__toString());
    if ($event === 'main') {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'No se pudo abrir el módulo. Comprueba que PHP tiene PDO SQLite habilitado y puede escribir los datos locales.';
        return;
    }
    EveBiz::json(['ok' => false, 'mensaje' => 'No se pudo completar la operación.'], 500);
}

