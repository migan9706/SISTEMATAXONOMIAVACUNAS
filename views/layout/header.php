<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($titulo ?? '') !== '' ? $titulo . ' · ' . APP_NAME : APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/salud.css?v=1" rel="stylesheet">
    <?php if ($rutaActual === 'taxonomia'): ?>
        <link href="assets/css/taxonomia.css?v=9" rel="stylesheet">
    <?php endif; ?>
</head>
<body class="tema-salud <?= $usuarioActual ? '' : 'visitante' ?> ruta-<?= e($rutaActual) ?>">

<?php
$esAdmin = !empty($usuarioActual['esAdministrador']);
$esModuloTaxonomia = in_array($rutaActual, ['taxonomia', 'faceta', 'termino', 'objeto', 'termino_objeto'], true);

$menu = [
    'explorar'    => ['Búsqueda', 'bi-search'],
    'informacion' => ['Información y estructura', 'bi-info-circle'],
    'grafo'       => ['Grafo', 'bi-share']
];

if ($esAdmin) {
    $menu = ['inicio' => ['Inicio', 'bi-house-door']] + $menu + [
        'taxonomia' => ['Taxonomía', 'bi-diagram-3'],
        'usuario'   => ['Usuarios', 'bi-people']
    ];
}
?>

<nav class="navbar navbar-expand-lg navbar-dark navbar-salud shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= e(url($esAdmin ? 'inicio' : 'explorar')) ?>">
            <span class="logo-salud"><i class="bi bi-shield-plus"></i></span> <?= e(APP_NAME) ?>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
                aria-controls="menuPrincipal" aria-expanded="false" aria-label="Mostrar menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as $menuRuta => [$menuTexto, $menuIcono]):
                    $activo = $rutaActual === $menuRuta || ($menuRuta === 'taxonomia' && $esModuloTaxonomia);
                ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activo ? 'active' : '' ?>" href="<?= e(url($menuRuta)) ?>"
                           <?= $activo ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= e($menuIcono) ?>"></i> <?= e($menuTexto) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($usuarioActual): ?>
                    <span class="navbar-text text-white">
                        <i class="bi bi-person-circle"></i> <?= e($usuarioActual['idusuario']) ?>
                    </span>

                    <form method="post" action="<?= e(url('auth', 'salir')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-light">
                            <i class="bi bi-box-arrow-right"></i> Salir
                        </button>
                    </form>
                <?php elseif ($rutaActual !== 'auth'): ?>
                    <a href="<?= e(url('auth', 'login')) ?>" class="btn btn-sm btn-light btn-login-nav">
                        <i class="bi bi-box-arrow-in-right"></i> Iniciar sesión
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['tipo']) ?> alert-dismissible fade show" role="alert" data-autocerrar="4000">
            <?= e($flash['mensaje']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>