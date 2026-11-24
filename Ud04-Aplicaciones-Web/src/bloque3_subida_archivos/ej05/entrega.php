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

const TAMANO_MAXIMO = 3 * 1024 * 1024; // 3 MiB
const DIRECTORIO_DESTINO = '/var/www/almacen-ud04';

$titulo = '';
$errores = [];
$entregado = false;
$nombreGuardado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Detectar si se ha superado post_max_size (POST vacío pero con Content-Length > 0)
    $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
    if (empty($_POST) && empty($_FILES) && $contentLength > 0) {
        $errores['memoria'] = 'El envío supera el tamaño máximo permitido por el servidor (post_max_size).';
    } else {
        // 1. Validar título
        $titulo = trim(campoTexto($_POST, 'titulo'));
        $longitudTitulo = mb_strlen($titulo, 'UTF-8');

        if ($titulo === '') {
            $errores['titulo'] = 'El título de la práctica es obligatorio.';
        } elseif ($longitudTitulo < 5 || $longitudTitulo > 80) {
            $errores['titulo'] = 'El título debe tener entre 5 y 80 caracteres.';
        }

        // 2. Validar archivo recibido en $_FILES['memoria']
        $tmpName = null;
        if (
            !isset($_FILES['memoria']) ||
            !is_array($_FILES['memoria']) ||
            !isset($_FILES['memoria']['error']) ||
            !is_int($_FILES['memoria']['error'])
        ) {
            $errores['memoria'] = 'No se ha recibido un archivo único válido.';
        } else {
            $archivo = $_FILES['memoria'];
            $codigoError = $archivo['error'];

            if ($codigoError === UPLOAD_ERR_NO_FILE) {
                $errores['memoria'] = 'Debes seleccionar un archivo PDF.';
            } elseif ($codigoError === UPLOAD_ERR_INI_SIZE || $codigoError === UPLOAD_ERR_FORM_SIZE) {
                $errores['memoria'] = 'El archivo supera el tamaño máximo permitido por el servidor.';
            } elseif ($codigoError !== UPLOAD_ERR_OK) {
                $errores['memoria'] = 'Se ha producido un error al subir el archivo (código ' . $codigoError . ').';
            } else {
                // Comprobaciones adicionales sobre el archivo subido correctamente
                $tmpName = $archivo['tmp_name'] ?? '';
                $tamano = $archivo['size'] ?? 0;

                if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
                    $errores['memoria'] = 'El archivo recibido no es una subida HTTP válida.';
                } elseif ($tamano <= 0) {
                    $errores['memoria'] = 'El archivo está vacío.';
                } elseif ($tamano > TAMANO_MAXIMO) {
                    $errores['memoria'] = 'El archivo supera el tamaño máximo permitido de 3 MiB.';
                } else {
                    // Comprobar tipo MIME real con Fileinfo
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($tmpName);
                    if ($mime !== 'application/pdf') {
                        $errores['memoria'] = 'El contenido del archivo no corresponde a un PDF válido.';
                    }
                }
            }
        }

        // 3. Guardar solo si TODOS los datos (título y memoria) son válidos
        if (empty($errores) && is_string($tmpName)) {
            if (!is_dir(DIRECTORIO_DESTINO) || !is_writable(DIRECTORIO_DESTINO)) {
                $errores['memoria'] = 'El directorio de almacenamiento no está disponible o no tiene permisos de escritura.';
            } else {
                $nombreGuardado = 'memoria_' . bin2hex(random_bytes(16)) . '.pdf';
                $rutaDestino = DIRECTORIO_DESTINO . DIRECTORY_SEPARATOR . $nombreGuardado;

                if (move_uploaded_file($tmpName, $rutaDestino)) {
                    $entregado = true;
                } else {
                    $errores['memoria'] = 'No se pudo guardar el archivo en el servidor.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ejercicio 5 - Entrega de memoria en PDF</title>
</head>
<body>
    <h1>Entrega de memoria de prácticas</h1>

    <?php if ($entregado): ?>
        <section>
            <h2>Memoria recibida</h2>
            <ul>
                <li><strong>Título:</strong> <?= e($titulo) ?></li>
                <li><strong>Archivo guardado como:</strong> <?= e($nombreGuardado) ?></li>
            </ul>
        </section>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data">
        <div>
            <label for="titulo">Título de la práctica:</label><br>
            <input type="text" id="titulo" name="titulo" value="<?= e($titulo) ?>" required minlength="5" maxlength="80">
            <?php if (isset($errores['titulo'])): ?>
                <p><?= e($errores['titulo']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="memoria">Memoria (PDF, máx. 3 MiB):</label><br>
            <input type="file" id="memoria" name="memoria" accept="application/pdf" required>
            <?php if (isset($errores['memoria'])): ?>
                <p><?= e($errores['memoria']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <button type="submit">Entregar memoria</button>
        </div>
    </form>
</body>
</html>
