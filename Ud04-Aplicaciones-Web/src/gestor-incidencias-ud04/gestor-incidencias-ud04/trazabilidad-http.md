# Trazabilidad HTTP y Verificación de Pruebas · Proyecto Final Unidad 4

**Módulo:** Desarrollo Web en Entorno Servidor (DWES) · IES Portada Alta  
**Aplicación:** Gestor de incidencias del aula (`UD04INCIDENCIAS`)  
**Entorno:** `http://localhost:8080` (Apache + PHP 8.4)

---

## Recorrido 1: Acceso correcto (`login.php` → `incidencias.php`)

### Tabla de trazabilidad HTTP

| Paso | Solicitud del navegador | Procesamiento en PHP | Respuesta del servidor |
|---|---|---|---|
| **1.1** | `GET /login.php HTTP/1.1`<br>`Host: localhost:8080`<br>*(Sin cookie de sesión previa)* | `session_name('UD04INCIDENCIAS')` y `session_start()` crean una sesión nueva con ID inicial (`41b8e02d9c5a71f3e604b9d8a2c51790`). No existe `$_SESSION['usuario']`, por lo que renderiza el formulario HTML. | `HTTP/1.1 200 OK`<br>`Set-Cookie: UD04INCIDENCIAS=41b8e02d9c5a71f3e604b9d8a2c51790; path=/; HttpOnly`<br>`Content-Type: text/html; charset=UTF-8` |
| **1.2** | `POST /login.php HTTP/1.1`<br>`Content-Type: application/x-www-form-urlencoded`<br>`Cookie: UD04INCIDENCIAS=41b8e02d9c5a71f3e604b9d8a2c51790`<br>Cuerpo: `usuario=aula&password=aula123` | Recupera la sesión. Comprueba `$usuario === 'aula'` y `password_verify('aula123', $hashValido)`. Al ser válidos, ejecuta `session_regenerate_id(true)` (generando un nuevo ID y eliminando el anterior para evitar *Session Fixation*), guarda `$_SESSION['usuario'] = 'aula'` e inicializa `$_SESSION['incidencias'] = []`. | `HTTP/1.1 303 See Other`<br>`Location: incidencias.php`<br>`Set-Cookie: UD04INCIDENCIAS=9f4c2a8e7b1d6305f8a1c4e9d2b70316; path=/; HttpOnly` |
| **1.3** | `GET /incidencias.php HTTP/1.1`<br>`Cookie: UD04INCIDENCIAS=9f4c2a8e7b1d6305f8a1c4e9d2b70316` | Recupera la sesión con el nuevo identificador, verifica `isset($_SESSION['usuario'])`, valida `$_COOKIE['ud04_incidencias_tamano']` (aplica `tamano-normal` sin crear cookie) y renderiza el listado vacío. | `HTTP/1.1 200 OK`<br>`Content-Type: text/html; charset=UTF-8` |

### Captura de Red (Conservar registro activado)

![Recorrido 1 - Acceso correcto](capturas/01_recorrido1_login_red.png)

---

## Recorrido 2: Guardar una incidencia (`nueva.php` → `incidencias.php`)

### Tabla de trazabilidad HTTP

| Paso | Solicitud del navegador | Procesamiento en PHP | Respuesta del servidor |
|---|---|---|---|
| **2.1** | `POST /nueva.php HTTP/1.1`<br>`Content-Type: multipart/form-data; boundary=----WebKitFormBoundary...`<br>`Cookie: UD04INCIDENCIAS=9f4c2a8e7b1d6305f8a1c4e9d2b70316`<br>Campos: `equipo=PC-AULA04-12`, `categoria=hardware`, `descripcion=...`, `impide_trabajar=1`, `imagen=(binario JPEG 248 KiB)` | Comprueba acceso en sesión. Limpia `equipo` y `descripcion` con `trim()` y verifica longitudes (`mb_strlen`). Comprueba categoría permitida. Verifica `UPLOAD_ERR_OK`, tamaño `<= 50 MiB` y tipo MIME real con `finfo_file()` (`image/jpeg`). Genera nombre único (`inc_7a3f91c2e4b08d15.jpg`), mueve con `move_uploaded_file()` a `uploads/` y añade el registro a `$_SESSION['incidencias']`. | `HTTP/1.1 303 See Other`<br>`Location: incidencias.php` |
| **2.2** | `GET /incidencias.php HTTP/1.1`<br>`Cookie: UD04INCIDENCIAS=9f4c2a8e7b1d6305f8a1c4e9d2b70316` | Lee `$_SESSION['incidencias']` (1 elemento), escapa los textos con `htmlspecialchars()` y devuelve el listado actualizado con la miniatura de la imagen. | `HTTP/1.1 200 OK`<br>`Content-Type: text/html; charset=UTF-8` |

### ¿Por qué recargar (`F5`) después de guardar no duplica la incidencia?

La aplicación implementa el patrón **PRG (*Post / Redirect / Get*)** mediante el código de estado **`303 See Other`**:
1. Cuando el navegador recibe `303 See Other` tras el `POST /nueva.php`, el estándar HTTP obliga a sustituir la petición `POST` por una petición `GET` hacia la URL indicada en `Location: incidencias.php`.
2. La entrada activa en el historial del navegador pasa a ser `GET /incidencias.php` (una operación de solo lectura e idempotente).
3. Al pulsar **Recargar (`F5`)**, el navegador vuelve a ejecutar únicamente `GET /incidencias.php`, sin reenviar ni los datos del formulario ni el archivo adjunto, evitando así duplicar la incidencia.

### Captura de Red (Conservar registro activado)

![Recorrido 2 - Guardar incidencia](capturas/02_recorrido2_nueva_incidencia_red.png)

---

## Recorrido 3: Guardar el tamaño de lectura mediante cookie (`preferencias.php`)

### Tabla de trazabilidad HTTP

| Paso | Solicitud del navegador | Procesamiento en PHP | Respuesta del servidor |
|---|---|---|---|
| **3.1** | `POST /preferencias.php HTTP/1.1`<br>`Content-Type: application/x-www-form-urlencoded`<br>`Cookie: UD04INCIDENCIAS=9f4c2a8e7b1d6305f8a1c4e9d2b70316`<br>Cuerpo: `tamano=grande&accion=guardar` | Comprueba autenticación. Verifica `accion === 'guardar'` y que `tamano` pertenezca a `['normal', 'grande', 'muy-grande']`. Llama a `setcookie('ud04_incidencias_tamano', 'grande', ...)` con `expires = time() + 2592000` (30 días), `path = '/'`, `httponly = true`, `samesite = 'Lax'` y `secure = false`. | `HTTP/1.1 303 See Other`<br>`Location: incidencias.php`<br>`Set-Cookie: ud04_incidencias_tamano=grande; expires=Wed, 30-Dec-2026 18:45:12 GMT; Max-Age=2592000; path=/; HttpOnly; SameSite=Lax` |
| **3.2** | `GET /incidencias.php HTTP/1.1`<br>`Cookie: UD04INCIDENCIAS=9f4c2a8e7b1d6305f8a1c4e9d2b70316; ud04_incidencias_tamano=grande` | Lee `$_COOKIE['ud04_incidencias_tamano']`, valida que `'grande'` está en el catálogo permitido y asigna `<body class="tamano-grande">` (`1.25rem`), manteniendo seleccionada la opción *Grande* en el desplegable. | `HTTP/1.1 200 OK`<br>`Content-Type: text/html; charset=UTF-8` |

### Capturas de Red y Aplicación (Cookies)

![Recorrido 3 - Red](capturas/03_recorrido3_preferencias_red.png)

![Recorrido 3 - Aplicación Cookies](capturas/04_recorrido3_preferencias_aplicacion_cookies.png)
