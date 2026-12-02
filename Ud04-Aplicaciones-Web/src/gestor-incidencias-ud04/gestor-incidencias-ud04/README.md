# Gestor de incidencias del aula (DWES · Unidad 4)

## 1. Dirección local y credenciales de acceso

- **Dirección local (Docker / Apache):** `http://localhost:8080/login.php`
- **Usuario:** `aula`
- **Contraseña:** `aula123`

> La contraseña se valida mediante `password_verify()` contra un hash generado una única vez con `password_hash('aula123', PASSWORD_DEFAULT)` y almacenado en `login.php`.

---

## 2. Estructura del proyecto

```text
gestor-incidencias-ud04/
├── login.php                 # Formulario de acceso y autenticación (POST + 303 + regeneración de ID)
├── incidencias.php           # Listado privado de incidencias de la sesión y preferencias de lectura
├── nueva.php                 # Formulario y validación completa en PHP + subida segura de imagen
├── preferencias.php          # Gestión de cookie ud04_incidencias_tamano (guardar / restablecer)
├── vaciar.php                # Vaciado exclusivo de $_SESSION['incidencias'] manteniendo sesión
├── logout.php                # Cierre de sesión, destrucción de $_SESSION y borrado de cookie de sesión
├── estilos.css               # Hoja de estilos y clases de tamaño (1rem, 1.25rem, 1.5rem)
├── uploads/                  # Directorio vacío destinado a las imágenes subidas (JPEG / PNG)
├── uploads.ini               # Configuración PHP: upload_max_filesize=100M y post_max_size=120M
├── docker-compose.yml        # Entorno Apache + PHP 8.4 listo para arrancar
├── README.md                 # Documentación de ejecución, credenciales y verificación de pruebas
├── trazabilidad-http.pdf     # Documento de trazabilidad HTTP con tablas y capturas de Red/Aplicación
├── trazabilidad-http.md      # Versión Markdown del informe de trazabilidad HTTP
└── capturas/                 # Capturas de pantalla de DevTools (Red y Aplicación)
```

---

## 3. Instrucciones de ejecución

### Opción A: Con Docker Compose (recomendada)

El proyecto incluye `docker-compose.yml` y `uploads.ini` configurados con `upload_max_filesize=100M` y `post_max_size=120M` para que PHP permita recibir archivos grandes antes de que la aplicación aplique su propio límite de **50 MiB** (`50 × 1024 × 1024` bytes).

1. Sitúate en la carpeta del proyecto:
   ```bash
   cd gestor-incidencias-ud04
   ```
2. Levanta el contenedor:
   ```bash
   docker compose up -d
   ```
3. Verifica permisos de escritura en `uploads/` para el usuario de Apache (`www-data`) dentro del contenedor (ya automatizado en `docker-compose.yml`):
   ```bash
   docker exec -it dwes-ud04-incidencias chown -R www-data:www-data /var/www/html/uploads
   docker exec -it dwes-ud04-incidencias chmod -R 775 /var/www/html/uploads
   ```
4. Abre en el navegador:
   `http://localhost:8080/login.php`

### Opción B: Con el servidor integrado de PHP (alternativa local)

```bash
php -d upload_max_filesize=100M -d post_max_size=120M -S localhost:8080
```

---

## 4. Comprobaciones realizadas (Apartado 9)

| # | Caso de prueba | Resultado verificado |
|---|---|---|
| 1 | Acceso directo a página privada sin autenticar y credenciales incorrectas | Redirige con `303 See Other` a `login.php`. Con credenciales erróneas muestra `Usuario o contraseña incorrectos`. |
| 2 | Incidencia válida sin imagen y con imagen (JPEG / PNG) | Se registra en `$_SESSION['incidencias']`, guarda la imagen con nombre único en `uploads/` y redirige `303` a `incidencias.php`. |
| 3 | Campos incorrectos (espacios, longitudes, categoría inválida) | Muestra el error junto a cada campo y conserva los valores introducidos y el estado de la casilla *Impide trabajar*. |
| 4 | Imagen de tipo no permitido o superior a 50 MiB | Se detecta mediante `finfo_file(FILEINFO_MIME_TYPE)` y comprobación de bytes (`> 52.428.800`). No guarda el archivo ni registra la incidencia. |
| 5 | Recarga (`F5`) del listado tras guardar una incidencia | Gracias al patrón **PRG (Post/Redirect/Get)** con estado `303`, recargar repite solo el `GET /incidencias.php` sin duplicar datos. |
| 6 | Cookie manipulada y botón «Restablecer tamaño» | Si `ud04_incidencias_tamano` contiene un valor inválido, se aplica `Normal (1rem)` sin crear cookie. «Restablecer tamaño» la borra con caducidad pasada. |
| 7 | Vaciar incidencias (`vaciar.php`) | Ejecuta `unset($_SESSION['incidencias'])`, conserva `$_SESSION['usuario']` y redirige `303` mostrando `Todavía no hay incidencias registradas`. |
| 8 | Cerrar sesión (`logout.php`) y acceso posterior a página privada | Vacía `$_SESSION`, destruye la sesión y expira la cookie `UD04INCIDENCIAS`. Cualquier visita posterior a `incidencias.php` redirige a `login.php`. |
| 9 | Volver a iniciar sesión tras cerrar sesión | Se conserva la cookie `ud04_incidencias_tamano` (tamaño de lectura), mientras que las incidencias de la sesión anterior ya no existen. |
| 10 | Otra pestaña del mismo perfil vs ventana de incógnito | Otra pestaña del mismo perfil comparte la cookie `UD04INCIDENCIAS` y ve las mismas incidencias; en incógnito tiene sesión independiente. |
