# pediaTrailers

pediaTrailers es un proyecto que hice en el terciario para descubrir películas y series, mirar tráilers y guardar favoritos. El catálogo se consulta en TMDB. Las cuentas, los comentarios y los favoritos se guardan en una base de datos local.

## Capturas

### Portada

![Portada de pediaTrailers con una película destacada y las tendencias del día](docs/capturas/portada.jpg)

### Ficha de una película

![Ficha de Dune: Parte dos con sinopsis, tráiler y plataformas](docs/capturas/ficha.jpg)

### Favoritos

![Biblioteca de favoritos con portadas de películas y series de muestra](docs/capturas/favoritos.jpg)

## Qué podés hacer

- Ver las tendencias del día y buscar por título con sugerencias mientras escribís.
- Explorar películas y series por género y consultar el Top 10 de cada tipo.
- Consultar los estrenos recientes y próximos en cines de Argentina, una semana por vez.
- Abrir la ficha de un título para ver el tráiler, la sinopsis, el reparto, las imágenes y las plataformas de streaming informadas para Argentina.
- Entrar como invitado o crear una cuenta con confirmación de contraseña.
- Con una cuenta, dejar comentarios y guardar o quitar favoritos. Podés deshacer la última eliminación, buscar en tu lista y ordenarla por título o por fecha de guardado.

## Herramientas del proyecto

| Herramienta | Para qué se usa |
| --- | --- |
| HTML, CSS y JavaScript | Pantallas adaptables, filtros, búsqueda con sugerencias y actualización de favoritos desde las tarjetas. JavaScript usa módulos nativos y la API Fetch. |
| Bootstrap 4.5.2, jQuery y Popper.js | Componentes de interfaz y ventanas de inicio de sesión y registro. |
| SweetAlert2 | Mensajes al enviar comentarios. |
| Google Fonts | Tipografías DM Sans y Outfit. |
| PHP 8.2 | Páginas, sesiones, registro, contraseñas con hash y operaciones de la biblioteca. Usa las extensiones `mysqli`, `mbstring` y `curl`. |
| MariaDB | Almacena usuarios, contraseñas, comentarios y favoritos. |
| TMDB | Provee el catálogo, las imágenes, las puntuaciones, los estrenos y los datos de plataformas de streaming. |
| YouTube | Reproduce los tráilers encontrados en TMDB mediante un reproductor integrado. |
| XAMPP | Entorno local de Windows con PHP, MariaDB, Apache y phpMyAdmin. Apache sirve la app si elegís correrla desde `htdocs`. |

## Cómo correrlo en Windows

Se probó con XAMPP, PHP **8.2.12** y MariaDB **10.4.32**. Para el catálogo, los tráilers y los recursos que se cargan desde CDN hace falta conexión a Internet. El proyecto se ejecuta directamente con PHP y el navegador, sin un paso de compilación.

Con XAMPP instalado, abrí PowerShell en la carpeta del proyecto y ejecutá [iniciar.ps1](iniciar.ps1).

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\iniciar.ps1
```

El script arranca MariaDB si hace falta, importa el esquema solo si la base está vacía y abre pediaTrailers en el navegador. Si ya tenés el sitio abierto, reutiliza el servidor. Podés indicar otra carpeta de XAMPP con `-XamppRoot`, otro puerto con `-Port` o evitar que abra el navegador con `-NoBrowser`.

### Configuración manual

1. Instalá XAMPP y arrancá **MySQL** en su panel de control. El servicio aparece con ese nombre aunque el motor incluido es MariaDB. Para instalar XAMPP con WinGet, ejecutá este comando en PowerShell.

   ```powershell
   winget install --id ApacheFriends.Xampp.8.2 -e --source winget
   ```

2. Abrí PowerShell en la carpeta que contiene [pelispedialogin.sql](pelispedialogin.sql). Con estos comandos creás la base e importás el respaldo.

   ```powershell
   & C:\xampp\mysql\bin\mysql.exe --host=127.0.0.1 --user=root -e 'CREATE DATABASE pelispedialogin CHARACTER SET utf8mb4'
   $dump = (Resolve-Path .\pelispedialogin.sql).Path
   $import = Start-Process C:\xampp\mysql\bin\mysql.exe -ArgumentList '--host=127.0.0.1','--user=root','--default-character-set=utf8mb4','pelispedialogin' -RedirectStandardInput $dump -NoNewWindow -PassThru -Wait
   if ($import.ExitCode -ne 0) { throw 'Falló la importación de la base de datos' }
   ```

   También podés arrancar **Apache**, entrar a phpMyAdmin en `http://localhost/phpmyadmin/`, crear la base `pelispedialogin` e importar el archivo desde la pestaña **Importar**. El archivo crea las tablas en una base vacía, sin cuentas, comentarios ni favoritos.

3. Desde la misma carpeta, levantá el servidor local con este comando.

   ```powershell
   & C:\xampp\php\php.exe -c C:\xampp\php\php.ini -S 127.0.0.1:8000
   ```

4. Abrí `http://127.0.0.1:8000/pages/login.php`. Podés elegir **Continuar como invitado** o crear una cuenta para usar comentarios y favoritos.

### Demo con una base separada

Si ya tenés la app en uso y querés probarla con una base separada, ejecutá el script con otro nombre de base y otro puerto. El script crea la base de la demo si todavía no existe.

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\iniciar.ps1 -Database pelispedialogin_demo -Port 8001
```

Abrí `http://127.0.0.1:8001/pages/login.php` y elegí **Continuar como invitado**. Para probar Favoritos y comentarios, creá una cuenta en la demo.

### Configuración local

- La app espera la base `pelispedialogin` en `127.0.0.1:3306`, con el usuario `root` y contraseña vacía, como en la configuración local de XAMPP usada en la prueba. Podés elegir otra base con `PEDIA_DB_NAME`.
- Las consultas a TMDB usan la clave configurada en [catalogo.js](pages/catalogo.js). Si cambiás de clave, revisá también [resultados.php](pages/resultados.php), los scripts [detalle-pelicula.js](pages/detalle-pelicula.js) y [detalle-serie.js](pages/detalle-serie.js), y los archivos [favoritos.php](pages/favoritos.php) y [favoritos-serie.php](pages/favoritos-serie.php).

### Alojamiento con Docker

El [Dockerfile](Dockerfile) prepara PHP y Apache para servir la app por el puerto 80. La base MariaDB se ejecuta aparte. Importá [pelispedialogin.sql](pelispedialogin.sql) una vez en una base vacía y configurá el servicio web con `PEDIA_DB_HOST`, `PEDIA_DB_PORT`, `PEDIA_DB_USER`, `PEDIA_DB_PASSWORD` y `PEDIA_DB_NAME`. Para una demo pública, usá una base independiente de la instalación local.

## Archivos principales

- [pages/](pages/) contiene las pantallas y las operaciones del servidor.
- [css/](css/) contiene los estilos. [pedia.css](css/pedia.css) reúne los estilos compartidos.
- [img/](img/) contiene las imágenes locales.
- [pelispedialogin.sql](pelispedialogin.sql) crea las tablas para una instalación limpia.

## Pruebas

[GitHub Actions](.github/workflows/pruebas.yml) prepara una base vacía y prueba el ingreso como invitado, el registro con confirmación de contraseña y las operaciones de guardar, quitar, deshacer y buscar favoritos. Las pruebas usan la app real y funcionan sin consultar TMDB.
