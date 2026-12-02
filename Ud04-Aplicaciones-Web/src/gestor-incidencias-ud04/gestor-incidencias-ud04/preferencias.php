<?php
session_name('UD04INCIDENCIAS');
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $tamanosPermitidos = ['normal', 'grande', 'muy-grande'];

    if ($accion === 'guardar') {
        $tamano = $_POST['tamano'] ?? '';
        if (in_array($tamano, $tamanosPermitidos, true)) {
            setcookie('ud04_incidencias_tamano', $tamano, [
                'expires'  => time() + (30 * 24 * 60 * 60),
                'path'     => '/',
                'secure'   => false,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    } elseif ($accion === 'restablecer') {
        setcookie('ud04_incidencias_tamano', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

header('Location: incidencias.php', true, 303);
exit;
