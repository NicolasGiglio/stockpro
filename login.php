<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (usuarioActual()) {
    redirigir('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = Database::get()->prepare('SELECT id, nombre, email, password_hash, rol FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($password, $usuario['password_hash'])) {
        session_regenerate_id(true); // evita fijación de sesión
        unset($usuario['password_hash']);
        $_SESSION['usuario'] = $usuario;
        flash('success', '¡Bienvenido, ' . $usuario['nombre'] . '!');
        redirigir('index.php');
    }
    $error = 'Email o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar · <?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="login-page">
    <form method="post" class="login-card" novalidate>
        <div class="brand brand-center"><span class="brand-logo">S</span> <?= APP_NAME ?></div>
        <p class="muted">Gestión de inventario simple y segura</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?= campoCsrf() ?>
        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" required autofocus>
        </label>
        <label>Contraseña
            <input type="password" name="password" required>
        </label>
        <button class="btn btn-primary btn-block">Ingresar</button>
        <p class="hint">Demo: <code>admin@stockpro.test</code> / <code>admin123</code></p>
    </form>
</body>
</html>
