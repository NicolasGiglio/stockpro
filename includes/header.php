<?php
/** @var string $titulo  Título de la página actual */
$paginaActual = basename($_SERVER['SCRIPT_NAME']);
$menu = [
    'index.php'       => ['Dashboard',   '▦'],
    'productos.php'   => ['Productos',   '▤'],
    'movimientos.php' => ['Movimientos', '⇄'],
    'categorias.php'  => ['Categorías',  '◫'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo ?? '') ?> · <?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="brand"><span class="brand-logo">S</span> <?= APP_NAME ?></div>
        <nav>
            <?php foreach ($menu as $archivo => [$texto, $icono]): ?>
                <a href="<?= $archivo ?>" class="<?= $paginaActual === $archivo ? 'active' : '' ?>">
                    <span class="icon"><?= $icono ?></span> <?= $texto ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <div>
                <strong><?= e(usuarioActual()['nombre']) ?></strong>
                <small><?= e(usuarioActual()['rol']) ?></small>
            </div>
            <a href="logout.php" class="btn btn-ghost btn-sm">Salir</a>
        </div>
    </aside>
    <main class="content">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Abrir menú">☰</button>
            <h1><?= e($titulo ?? '') ?></h1>
        </header>
        <?php foreach (obtenerFlashes() as $f): ?>
            <div class="alert alert-<?= e($f['tipo']) ?>" data-autoclose><?= e($f['mensaje']) ?></div>
        <?php endforeach; ?>
