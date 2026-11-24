<?php
declare(strict_types=1);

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

$nombre = '';
$email = '';
$edad = '';
$errores = [];
$valido = false;
$edadEntero = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim(campoTexto($_POST, 'nombre'));
    $email = trim(campoTexto($_POST, 'email'));
    $edad = trim(campoTexto($_POST, 'edad'));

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

    // Validación de edad
    if ($edad === '') {
        $errores['edad'] = 'La edad es obligatoria.';
    } else {
        $edadValidada = filter_var($edad, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 16,
                'max_range' => 99,
            ],
        ]);
        if ($edadValidada === false) {
            $errores['edad'] = 'La edad debe ser un número entero entre 16 y 99.';
        } else {
            $edadEntero = $edadValidada;
        }
    }

    if (empty($errores)) {
        $valido = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ejercicio 1 - Inscripción a un taller</title>
</head>
<body>
    <h1>Inscripción a un taller de informática</h1>

    <?php if ($valido): ?>
        <section>
            <h2>Datos de inscripción válidos</h2>
            <ul>
                <li><strong>Nombre:</strong> <?= e($nombre) ?></li>
                <li><strong>Correo:</strong> <?= e($email) ?></li>
                <li><strong>Edad:</strong> <?= e((string) $edadEntero) ?></li>
            </ul>
            <p><em>Aviso: Esto es una demostración. No se ha guardado ni enviado la inscripción.</em></p>
        </section>
    <?php endif; ?>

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
            <label for="edad">Edad:</label><br>
            <input type="number" id="edad" name="edad" value="<?= e($edad) ?>" required min="16" max="99">
            <?php if (isset($errores['edad'])): ?>
                <p><?= e($errores['edad']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <button type="submit">Enviar inscripción</button>
        </div>
    </form>
</body>
</html>
