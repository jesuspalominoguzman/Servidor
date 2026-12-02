<?php
session_name('UD04INCIDENCIAS');
session_start();

if (isset($_SESSION['usuario'])) {
    header('Location: incidencias.php', true, 303);
    exit;
}

$usuarioValido = 'aula';
$hashValido = '$2y$10$eYFSX7uIWKv9as6AfLQ3ruVfHLqUSYyV6BImDnt1KyXfiTP1GqTGa';

$tamanosPermitidos = ['normal', 'grande', 'muy-grande'];
$tamanoCookie = $_COOKIE['ud04_incidencias_tamano'] ?? '';
$tamanoActual = in_array($tamanoCookie, $tamanosPermitidos, true) ? $tamanoCookie : 'normal';
$claseTamano = 'tamano-' . $tamanoActual;

$usuarioIntroducido = '';
$errorAcceso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioIntroducido = trim($_POST['usuario'] ?? '');
    $passwordIntroducida = $_POST['password'] ?? '';

    if ($usuarioIntroducido === $usuarioValido && password_verify($passwordIntroducida, $hashValido)) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = $usuarioValido;
        if (!isset($_SESSION['incidencias']) || !is_array($_SESSION['incidencias'])) {
            $_SESSION['incidencias'] = [];
        }

        header('Location: incidencias.php', true, 303);
        exit;
    }

    $errorAcceso = 'Usuario o contraseña incorrectos';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso · Gestor de incidencias del aula</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="<?= htmlspecialchars($claseTamano, ENT_QUOTES, 'UTF-8') ?>">
    <main class="contenedor-estrecho">
        <div class="tarjeta">
            <h1>Gestor de incidencias</h1>
            <p>Inicia sesión para consultar y registrar incidencias en los equipos del aula.</p>

            <?php if ($errorAcceso !== ''): ?>
                <div class="alerta-error" role="alert">
                    <?= htmlspecialchars($errorAcceso, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="post">
                <div class="grupo-campo">
                    <label for="usuario">Usuario</label>
                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        value="<?= htmlspecialchars($usuarioIntroducido, ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="grupo-campo">
                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primario">Entrar</button>
            </form>

            <div class="credenciales-ayuda">
                <strong>Credenciales de prueba:</strong> usuario <code>aula</code> · contraseña <code>aula123</code>
            </div>
        </div>
    </main>
</body>
</html>
