<?php
session_name('UD04INCIDENCIAS');
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php', true, 303);
    exit;
}

$tamanosPermitidos = ['normal', 'grande', 'muy-grande'];
$tamanoCookie = $_COOKIE['ud04_incidencias_tamano'] ?? '';
$tamanoActual = in_array($tamanoCookie, $tamanosPermitidos, true) ? $tamanoCookie : 'normal';
$claseTamano = 'tamano-' . $tamanoActual;

$categoriasPermitidas = [
    'hardware' => 'Hardware',
    'software' => 'Software',
    'red'      => 'Red',
];

$equipo = '';
$categoria = '';
$descripcion = '';
$impideTrabajar = false;
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
        $errores['general'] = 'El archivo enviado supera el tamaño máximo aceptado por el servidor.';
    } else {
        $equipo = trim($_POST['equipo'] ?? '');
        $longitudEquipo = function_exists('mb_strlen') ? mb_strlen($equipo, 'UTF-8') : strlen($equipo);
        if ($equipo === '') {
            $errores['equipo'] = 'El campo equipo es obligatorio.';
        } elseif ($longitudEquipo < 2 || $longitudEquipo > 30) {
            $errores['equipo'] = 'El equipo debe tener entre 2 y 30 caracteres sin contar espacios iniciales y finales.';
        }

        $categoria = $_POST['categoria'] ?? '';
        if (!array_key_exists($categoria, $categoriasPermitidas)) {
            $errores['categoria'] = 'Debes seleccionar una categoría válida (hardware, software o red).';
        }

        $descripcion = trim($_POST['descripcion'] ?? '');
        $longitudDescripcion = function_exists('mb_strlen') ? mb_strlen($descripcion, 'UTF-8') : strlen($descripcion);
        if ($descripcion === '') {
            $errores['descripcion'] = 'La descripción de la incidencia es obligatoria.';
        } elseif ($longitudDescripcion < 10 || $longitudDescripcion > 300) {
            $errores['descripcion'] = 'La descripción debe tener entre 10 y 300 caracteres sin contar espacios iniciales y finales.';
        }

        $impideTrabajar = isset($_POST['impide_trabajar']);

        $hayImagen = false;
        $extensionImagen = '';
        $tamanoMaximo = 50 * 1024 * 1024;
        $tiposPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
        ];

        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            $errorSubida = $_FILES['imagen']['error'];

            if ($errorSubida === UPLOAD_ERR_INI_SIZE || $errorSubida === UPLOAD_ERR_FORM_SIZE) {
                $errores['imagen'] = 'La imagen supera el límite máximo permitido de 50 MiB.';
            } elseif ($errorSubida !== UPLOAD_ERR_OK) {
                $errores['imagen'] = 'Error durante la subida de la imagen (código ' . $errorSubida . ').';
            } else {
                $tmpNombre = $_FILES['imagen']['tmp_name'];
                $tamanoArchivo = (int) $_FILES['imagen']['size'];

                if (!is_uploaded_file($tmpNombre)) {
                    $errores['imagen'] = 'El archivo recibido no es una subida válida.';
                } elseif ($tamanoArchivo <= 0 || $tamanoArchivo > $tamanoMaximo) {
                    $errores['imagen'] = 'El archivo no puede superar los 50 MiB.';
                } else {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeReal = $finfo ? finfo_file($finfo, $tmpNombre) : '';
                    if ($finfo) {
                        finfo_close($finfo);
                    }

                    if (!isset($tiposPermitidos[$mimeReal])) {
                        $errores['imagen'] = 'Formato no válido. Solo se permiten imágenes JPEG o PNG reales.';
                    } else {
                        $hayImagen = true;
                        $extensionImagen = $tiposPermitidos[$mimeReal];
                    }
                }
            }
        }

        if (empty($errores)) {
            $rutaImagen = '';

            if ($hayImagen) {
                $directorioUploads = __DIR__ . '/uploads';
                if (!is_dir($directorioUploads) || !is_writable($directorioUploads)) {
                    $errores['imagen'] = 'No se puede guardar la imagen: la carpeta uploads/ no tiene permisos de escritura.';
                } else {
                    $nombreArchivo = 'inc_' . bin2hex(random_bytes(8)) . '.' . $extensionImagen;
                    $destino = $directorioUploads . '/' . $nombreArchivo;

                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
                        $rutaImagen = 'uploads/' . $nombreArchivo;
                    } else {
                        $errores['imagen'] = 'No se pudo mover la imagen subida a uploads/.';
                    }
                }
            }

            if (empty($errores)) {
                if (!isset($_SESSION['incidencias']) || !is_array($_SESSION['incidencias'])) {
                    $_SESSION['incidencias'] = [];
                }

                $_SESSION['incidencias'][] = [
                    'equipo'          => $equipo,
                    'categoria'       => $categoria,
                    'descripcion'     => $descripcion,
                    'impide_trabajar' => $impideTrabajar,
                    'imagen'          => $rutaImagen,
                ];

                header('Location: incidencias.php', true, 303);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva incidencia · Gestor del aula</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="<?= htmlspecialchars($claseTamano, ENT_QUOTES, 'UTF-8') ?>">
    <div class="contenedor">
        <header class="cabecera-app">
            <div>
                <h1>Registrar nueva incidencia</h1>
                <p>Completa los datos del equipo afectado</p>
            </div>
            <div class="info-sesion">
                <span class="insignia-usuario">
                    Usuario: <strong><?= htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <a href="incidencias.php" class="btn btn-neutro">Volver al listado</a>
            </div>
        </header>

        <main class="tarjeta">
            <h2>Formulario de incidencia</h2>

            <?php if (isset($errores['general'])): ?>
                <div class="alerta-error" role="alert">
                    <?= htmlspecialchars($errores['general'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="nueva.php" method="post" enctype="multipart/form-data">
                <div class="grupo-campo">
                    <label for="equipo">Equipo *</label>
                    <input
                        type="text"
                        id="equipo"
                        name="equipo"
                        minlength="2"
                        maxlength="30"
                        value="<?= htmlspecialchars($equipo, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Ej.: PC-AULA04-08"
                        required
                    >
                    <span class="ayuda-campo">Entre 2 y 30 caracteres (sin contar espacios iniciales ni finales).</span>
                    <?php if (isset($errores['equipo'])): ?>
                        <span class="error-campo"><?= htmlspecialchars($errores['equipo'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="grupo-campo">
                    <label for="categoria">Categoría *</label>
                    <select id="categoria" name="categoria" required>
                        <option value="">-- Selecciona una categoría --</option>
                        <?php foreach ($categoriasPermitidas as $valor => $etiqueta): ?>
                            <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" <?= $categoria === $valor ? 'selected' : '' ?>>
                                <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['categoria'])): ?>
                        <span class="error-campo"><?= htmlspecialchars($errores['categoria'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="grupo-campo">
                    <label for="descripcion">Descripción *</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="4"
                        minlength="10"
                        maxlength="300"
                        placeholder="Describe el problema observado en el equipo..."
                        required
                    ><?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <span class="ayuda-campo">Entre 10 y 300 caracteres (sin contar espacios iniciales ni finales).</span>
                    <?php if (isset($errores['descripcion'])): ?>
                        <span class="error-campo"><?= htmlspecialchars($errores['descripcion'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="grupo-casilla">
                    <input
                        type="checkbox"
                        id="impide_trabajar"
                        name="impide_trabajar"
                        value="1"
                        <?= $impideTrabajar ? 'checked' : '' ?>
                    >
                    <label for="impide_trabajar">Impide trabajar con el equipo</label>
                </div>

                <div class="grupo-campo">
                    <label for="imagen">Imagen (opcional)</label>
                    <input
                        type="file"
                        id="imagen"
                        name="imagen"
                        accept="image/jpeg,image/png"
                    >
                    <span class="ayuda-campo">Formatos permitidos: JPEG o PNG. Tamaño máximo: 50 MiB. Si hay errores en el formulario, deberás volver a seleccionarla.</span>
                    <?php if (isset($errores['imagen'])): ?>
                        <span class="error-campo"><?= htmlspecialchars($errores['imagen'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="barra-acciones">
                    <button type="submit" class="btn btn-primario">Guardar incidencia</button>
                    <a href="incidencias.php" class="btn btn-neutro">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</body>
</html>
