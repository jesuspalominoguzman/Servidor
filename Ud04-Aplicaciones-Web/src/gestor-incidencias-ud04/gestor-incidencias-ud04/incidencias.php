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

$incidencias = (isset($_SESSION['incidencias']) && is_array($_SESSION['incidencias']))
    ? $_SESSION['incidencias']
    : [];
$totalIncidencias = count($incidencias);

$etiquetasCategorias = [
    'hardware' => 'Hardware',
    'software' => 'Software',
    'red'      => 'Red',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de incidencias · Gestor del aula</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="<?= htmlspecialchars($claseTamano, ENT_QUOTES, 'UTF-8') ?>">
    <div class="contenedor">
        <header class="cabecera-app">
            <div>
                <h1>Gestor de incidencias del aula</h1>
                <p>Registro por sesión de incidencias técnicas en equipos del aula</p>
            </div>
            <div class="info-sesion">
                <span class="insignia-usuario">
                    Usuario: <strong><?= htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <form action="logout.php" method="post" class="form-en-linea">
                    <button type="submit" class="btn btn-peligro">Cerrar sesión</button>
                </form>
            </div>
        </header>

        <section class="tarjeta" aria-label="Opciones y preferencias">
            <div class="barra-acciones">
                <div>
                    <a href="nueva.php" class="btn btn-primario">+ Nueva incidencia</a>
                    <form action="vaciar.php" method="post" class="form-en-linea">
                        <button type="submit" class="btn btn-aviso">Vaciar incidencias</button>
                    </form>
                </div>

                <form action="preferencias.php" method="post" class="panel-preferencias">
                    <label for="tamano">Tamaño de lectura:</label>
                    <select id="tamano" name="tamano">
                        <option value="normal" <?= $tamanoActual === 'normal' ? 'selected' : '' ?>>Normal (1rem)</option>
                        <option value="grande" <?= $tamanoActual === 'grande' ? 'selected' : '' ?>>Grande (1.25rem)</option>
                        <option value="muy-grande" <?= $tamanoActual === 'muy-grande' ? 'selected' : '' ?>>Muy grande (1.5rem)</option>
                    </select>
                    <button type="submit" name="accion" value="guardar" class="btn btn-secundario">Guardar tamaño</button>
                    <button type="submit" name="accion" value="restablecer" class="btn btn-neutro">Restablecer tamaño</button>
                </form>
            </div>
        </section>

        <main class="tarjeta">
            <div class="resumen-listado">
                <h2>Incidencias registradas</h2>
                <span class="contador-incidencias">Total: <?= $totalIncidencias ?></span>
            </div>

            <?php if ($totalIncidencias === 0): ?>
                <p class="mensaje-vacio">Todavía no hay incidencias registradas</p>
            <?php else: ?>
                <div class="lista-incidencias">
                    <?php foreach ($incidencias as $indice => $incidencia): ?>
                        <?php
                        $equipo = $incidencia['equipo'] ?? '';
                        $categoriaClave = $incidencia['categoria'] ?? '';
                        $categoriaTexto = $etiquetasCategorias[$categoriaClave] ?? $categoriaClave;
                        $descripcion = $incidencia['descripcion'] ?? '';
                        $impide = !empty($incidencia['impide_trabajar']);
                        $rutaImagen = $incidencia['imagen'] ?? '';
                        ?>
                        <article class="item-incidencia">
                            <div class="datos-incidencia">
                                <div class="cabecera-item">
                                    <strong>#<?= $indice + 1 ?> · <?= htmlspecialchars($equipo, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="etiqueta etiqueta-categoria">
                                        <?= htmlspecialchars($categoriaTexto, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($impide): ?>
                                        <span class="etiqueta etiqueta-bloqueante">Impide trabajar: Sí</span>
                                    <?php else: ?>
                                        <span class="etiqueta etiqueta-no-bloqueante">Impide trabajar: No</span>
                                    <?php endif; ?>
                                </div>
                                <p class="descripcion-incidencia">
                                    <?= nl2br(htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8')) ?>
                                </p>
                            </div>

                            <div class="contenedor-imagen">
                                <?php if ($rutaImagen !== ''): ?>
                                    <img
                                        src="<?= htmlspecialchars($rutaImagen, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Imagen adjunta de <?= htmlspecialchars($equipo, ENT_QUOTES, 'UTF-8') ?>"
                                        class="imagen-incidencia"
                                    >
                                <?php else: ?>
                                    <span class="sin-imagen">Sin imagen</span>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
