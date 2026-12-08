<?php
/**
 * Front controller: todas las peticiones pasan por aquí.
 * URL: index.php?c=<controlador>&a=<accion>
 */
declare(strict_types=1);

session_start();

require __DIR__ . '/config/config.php';
require __DIR__ . '/core/helpers.php';

spl_autoload_register(function (string $clase): void {
    foreach (['core', 'models', 'controllers'] as $carpeta) {
        $archivo = __DIR__ . "/$carpeta/$clase.php";
        if (is_file($archivo)) {
            require $archivo;
            return;
        }
    }
});

// Rutas permitidas: nombre en la URL => clase del controlador
$rutas = [
    'inicio'         => 'HomeController',
    'auth'           => 'AuthController',
    'explorar'       => 'ExplorarController',
    'grafo'          => 'GrafoController',
    'informacion'    => 'InformacionController',
    'taxonomia'      => 'TaxonomiaController',
    'faceta'         => 'FacetaController',
    'termino'        => 'TerminoController',
    'objeto'         => 'ObjetoController',
    'termino_objeto' => 'TerminoObjetoController',
    'usuario'        => 'UsuarioController',
];

$c = $_GET['c'] ?? 'inicio';
$a = $_GET['a'] ?? 'index';

if (!isset($rutas[$c]) || !preg_match('/^[a-zA-Z]+$/', $a)) {
    http_response_code(404);
    exit('Página no encontrada.');
}

try {
    $controlador = new $rutas[$c]();
    // is_callable respeta la visibilidad: solo se pueden invocar métodos públicos
    if (!is_callable([$controlador, $a])) {
        http_response_code(404);
        exit('Acción no encontrada.');
    }
    $controlador->$a();
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h1>Error de conexión con la base de datos</h1>';
    echo '<p>Verifica que importaste <code>database.sql</code> en phpMyAdmin y que los datos de ';
    echo '<code>config/config.php</code> son correctos.</p>';
    echo '<pre>' . e($e->getMessage()) . '</pre>';
}
