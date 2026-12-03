<?php
/**
 * Session-based login page.
 *
 *   GET  -> renders the login form (redirects to the app when already logged in)
 *   POST -> verifies credentials against the usuarios table and starts a session
 */

declare(strict_types=1);

session_start();

if (isset($_SESSION['usuario'])) {
    header('Location: /public/index.php');
    exit;
}

require __DIR__ . '/../api/config.php';

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($usuario === '' || $password === '') {
        $errores[] = 'El usuario y la contraseña son obligatorios.';
    } else {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE usuario = :usuario');
        $stmt->execute(['usuario' => $usuario]);
        $fila = $stmt->fetch();

        if ($fila !== false && password_verify($password, $fila['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = $fila['usuario'];
            header('Location: /public/index.php');
            exit;
        }

        $errores[] = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesion &mdash; Clientes CRUD</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <header class="page-header">
            <h1>Clientes</h1>
            <p class="subtitle">Inicia sesi&oacute;n para continuar</p>
        </header>

        <section class="card">
            <h2>Iniciar sesi&oacute;n</h2>
            <form id="form-login" method="post" action="login.php">
                <div class="grid">
                    <label>
                        Usuario *
                        <input type="text" id="usuario" name="usuario" maxlength="50" required autocomplete="username">
                    </label>
                    <label>
                        Contrase&ntilde;a *
                        <input type="password" id="password" name="password" maxlength="200" required autocomplete="current-password">
                    </label>
                </div>
                <p id="login-errores" class="mensaje" role="alert"><?php
                    foreach ($errores as $error) {
                        echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . ' ';
                    }
                ?></p>
                <button type="submit" id="btn-login" class="btn btn-primary">Entrar</button>
            </form>
        </section>
    </main>
</body>
</html>
