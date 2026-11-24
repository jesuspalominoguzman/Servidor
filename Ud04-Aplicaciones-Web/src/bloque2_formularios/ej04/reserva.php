<?php
declare(strict_types=1);

/*
 * EXPLICACIÓN SOBRE LA PERSISTENCIA DE DATOS:
 * 1. Por qué los datos pueden volver a aparecer en el formulario con errores:
 *    Cuando el formulario se envía por POST y falla la validación, el mismo script
 *    PHP procesa los datos y genera de nuevo el HTML en la misma petición HTTP.
 *    Las variables ($nombre, $email, $actividad, $plazas) siguen existiendo en memoria
 *    durante esa ejecución y se imprimen en los atributos value/selected del HTML.
 *
 * 2. Por qué no están disponibles automáticamente en resultado.php:
 *    HTTP es un protocolo sin estado (stateless). Al realizar una redirección 303,
 *    el script actual termina (exit) y libera toda su memoria. El navegador realiza
 *    una nueva petición GET independiente hacia resultado.php. Como no usamos sesiones,
 *    cookies, base de datos ni parámetros en la URL, resultado.php no tiene acceso
 *    a las variables de la petición POST anterior.
 */

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function campoTexto(array $fuente, string $clave, string $defecto = ''): string
{
    if (!isset($fuente[$clave]) || !is_string($fuente[$clave])) {
        return $defecto;
    }
    return $fuente[$clave];
}

$actividadesPermitidas = [
    'robotica'   => 'Robótica',
    'fotografia' => 'Fotografía',
    'astronomia' => 'Astronomía',
];

$nombre = '';
$email = '';
$actividad = '';
$plazas = '1';
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim(campoTexto($_POST, 'nombre'));
    $email = trim(campoTexto($_POST, 'email'));
    $actividadRecibida = campoTexto($_POST, 'actividad');
    $plazas = trim(campoTexto($_POST, 'plazas'));

    // Validación de nombre
    $longitudNombre = mb_strlen($nombre, 'UTF-8');
    if ($nombre === '') {
        $errores['nombre'] = 'El nombre es obligatorio.';
    } elseif ($longitudNombre < 3 || $longitudNombre > 60) {
        $errores['nombre'] = 'El nombre debe tener entre 3 y 60 caracteres.';
    }

    // Validación de correo
    if ($email === '') {
        $errores['email'] = 'El correo electrónico es obligatorio.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errores['email'] = 'Introduce un correo electrónico válido.';
    }

    // Validación de actividad
    if ($actividadRecibida === '') {
        $errores['actividad'] = 'Debes seleccionar una actividad.';
    } elseif (!array_key_exists($actividadRecibida, $actividadesPermitidas)) {
        $errores['actividad'] = 'La actividad seleccionada no es válida.';
    } else {
        $actividad = $actividadRecibida;
    }

    // Validación de plazas
    if ($plazas === '') {
        $errores['plazas'] = 'El número de plazas es obligatorio.';
    } else {
        $plazasValidadas = filter_var($plazas, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => 5,
            ],
        ]);
        if ($plazasValidadas === false) {
            $errores['plazas'] = 'Las plazas deben ser un número entero entre 1 y 5.';
        }
    }

    // Redirección 303 (patrón PRG: Post/Redirect/Get) antes de cualquier salida HTML
    if (empty($errores)) {
        header('Location: resultado.php', true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ejercicio 4 - Reserva de una actividad</title>
</head>
<body>
    <h1>Reserva de actividad en el centro cultural</h1>

    <form method="post" action="">
        <div>
            <label for="nombre">Nombre:</label><br>
            <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" required minlength="3" maxlength="60">
            <?php if (isset($errores['nombre'])): ?>
                <p><?= e($errores['nombre']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="email">Correo:</label><br>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
            <?php if (isset($errores['email'])): ?>
                <p><?= e($errores['email']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="actividad">Actividad:</label><br>
            <select id="actividad" name="actividad" required>
                <option value="">Selecciona una actividad</option>
                <?php foreach ($actividadesPermitidas as $valor => $etiqueta): ?>
                    <option value="<?= e($valor) ?>" <?= $actividad === $valor ? 'selected' : '' ?>>
                        <?= e($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['actividad'])): ?>
                <p><?= e($errores['actividad']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="plazas">Plazas:</label><br>
            <input type="number" id="plazas" name="plazas" value="<?= e($plazas) ?>" required min="1" max="5">
            <?php if (isset($errores['plazas'])): ?>
                <p><?= e($errores['plazas']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <button type="submit">Solicitar reserva</button>
        </div>
    </form>
</body>
</html>
