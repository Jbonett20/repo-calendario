# 🎂 monchomania

Plataforma web **responsive** para gestionar los cumpleaños, las noticias y las publicaciones de una comunidad.
Construida con **PHP nativo (PDO + POO)**, **MySQL/MariaDB**, **Bootstrap 5**, **JavaScript (Fetch API)** y **Composer**.

Los comentarios de Noticias, Publicaciones y saludos de cumpleaños admiten respuestas y "me gusta".
En Noticias se puede abrir la lista de personas que dieron "me gusta". La app instalable señala
notificaciones sin leer y publicaciones nuevas con una insignia roja cuando el navegador y el
sistema operativo admiten la Badging API; mientras la app está abierta, el estado se actualiza
periódicamente.

---

## 🧰 Tecnologías

| Capa       | Tecnología                                        |
|------------|---------------------------------------------------|
| Backend    | PHP 7.4+ (PDO, prepared statements, POO)          |
| BD         | MySQL / MariaDB                                   |
| Frontend   | HTML5, CSS3 (variables), Bootstrap 5, JS ES6+     |
| Entorno    | Composer + `vlucas/phpdotenv` (archivo `.env`)    |

---

## 🚀 Instalación local (XAMPP)

1. Copia el proyecto dentro de `htdocs` (por ejemplo `C:\xampp\htdocs\misproyectos\moncho`).
2. Instala las dependencias de Composer:
   ```bash
   composer install
   ```
   > Si no tienes Composer, la app funciona igualmente gracias al cargador `.env` de respaldo.
3. Crea la base de datos importando `schema.sql` en phpMyAdmin
   (`http://localhost/phpmyadmin` → pestaña **Importar** → elegir `schema.sql`).
   Esto es solo para una base nueva: el esquema contiene instrucciones `DROP TABLE`
   y no debe importarse completo sobre una base con datos existentes.
4. Configura el archivo `.env` con tus credenciales (ver sección siguiente).
5. Abre en el navegador:
   ```
   http://localhost/misproyectos/moncho
   ```

### Credenciales por defecto

| Rol               | Usuario | Email (opcional)       | Contraseña |
|-------------------|---------|------------------------|------------|
| Superadministrador| `admin` | admin@monchomania.com  | `admin123` |

> El inicio de sesión se hace con **nombre de usuario + contraseña** (el correo es opcional al registrarse).
> **Importante:** cambia esta contraseña después del primer inicio de sesión.

### Requisito de edad

Para registrarse hay que ser **mayor de edad (18 años o más)**. El campo de fecha de nacimiento
acepta cualquier fecha y, al enviar el formulario, se avisa si la persona es menor (y el servidor
lo valida también al crear la cuenta y al editarla desde el perfil). El límite se cambia en un
solo sitio: `edad_minima_registro()` en [`config/app.php`](./config/app.php).

---

## ⚙️ Configuración del `.env`

Copia `.env.example` a `.env` (o edita el `.env` existente) y ajusta:

```env
APP_NAME="monchomania"
APP_ENV=production        # local | production
APP_DEBUG=false           # true solo en desarrollo

APP_URL=https://tudominio.com          # SIN barra final

DB_HOST=localhost
DB_PORT=3306
DB_NAME=monchomania
DB_USER=tu_usuario_mysql
DB_PASS=tu_contraseña_mysql

APP_TIMEZONE=America/Bogota
```

- `APP_URL` debe coincidir con la URL real desde la que se accede al sitio
  (ej. `http://localhost/misproyectos/moncho` en local, `https://tudominio.com` en producción).
- Nunca subas el `.env` con credenciales reales a un repositorio público.

---

## 🌐 Despliegue en Hostinger

1. **Subir archivos:** copia el contenido del proyecto a `public_html`
   (o a una subcarpeta como `public_html/monchomania` si es un sitio secundario).
   En ese caso, actualiza `APP_URL` en `.env`.
2. **Instalar dependencias:** si el plan tiene acceso SSH:
   ```bash
   composer install --no-dev
   ```
   Si no hay SSH, ejecuta `composer install` en local y sube la carpeta `vendor/` completa.
3. **Crear la BD:** en *hPanel → Bases de datos MySQL* crea una base de datos y un usuario,
   anota host/nombre/usuario/contraseña y ponlos en `.env`.
4. **Actualizar la base de datos:**
   - En una base nueva, importa `schema.sql` desde *hPanel → phpMyAdmin → Importar*.
   - En una instalación existente, primero realiza un respaldo. No importes el archivo completo:
     sus instrucciones `DROP TABLE` borrarían las tablas actuales. En phpMyAdmin selecciona la
     base existente y ejecuta únicamente los bloques de Kit Escolar de `schema.sql`: las tres
     tablas y la fila inicial de configuración (sección `Kit Escolar: configuración, inscripciones
     y menores`), y luego las semillas del módulo y sus permisos (sección `Kit Escolar queda
     oculto para usuarios...`). Estos bloques usan `CREATE TABLE IF NOT EXISTS` y no reinician
     inscripciones ni permisos que ya existan. El usuario inicia sesión con su cuenta existente;
     Kit Escolar no crea cuentas ni contraseñas para los menores, y cada cuenta puede inscribirse
     una sola vez. Si `kit_escolar_inscripciones` ya existía de una versión anterior del módulo,
     comprueba primero que no haya inscripciones duplicadas por usuario:
     ```sql
     SELECT id_usuario, COUNT(*) AS cantidad
       FROM kit_escolar_inscripciones
      GROUP BY id_usuario
     HAVING COUNT(*) > 1;
     ```
     Resuelve cualquier duplicado antes de ejecutar
     `ALTER TABLE kit_escolar_inscripciones ADD UNIQUE KEY uq_Kit_escolar_inscripciones_usuario (id_usuario);`.
     No ejecutes ese `ALTER TABLE` si la tabla acaba de crearse con el bloque actualizado de `schema.sql`.
     El superadministrador puede exportar desde los registros un CSV compatible con Excel, con una fila
     por menor y el usuario y responsable que lo inscribieron.
5. **Permisos de escritura:** la carpeta `uploads/` (y `uploads/profiles`, `uploads/news`, `uploads/posts`)
   debe tener permisos de escritura (755/775 normalmente es suficiente).
6. **Accede** a tu dominio y entra con `admin@monchomania.com` / `admin123`.

---

## 📁 Estructura de archivos

```
moncho/                        (proyecto "monchomania")
├── config/
│   ├── app.php                # Bootstrap, .env, sesión, helpers, uploads
│   └── database.php           # Conexión PDO (Singleton)
├── uploads/
│   ├── profiles/              # Fotos de perfil subidas
│   ├── news/                  # Imágenes de noticias
│   └── posts/                 # Imágenes de las publicaciones
├── assets/
│   ├── css/style.css          # Estilos (azul rey #012C94, Montserrat/Poppins)
│   ├── js/main.js             # Calendario, comentarios, noticias, publicaciones, admin
│   └── img/
│       ├── logo.png           # Logo completo (emblema + nombre + lema)
│       ├── favicon.png        # Solo el emblema (icono del sitio)
│       └── avatar-default.svg # Avatar por defecto
├── includes/
│   ├── header.php             # Cabecera HTML
│   ├── footer.php             # Pie de página
│   ├── navbar.php             # Navegación (respeta roles y visibilidad)
│   └── auth_middleware.php    # Protección de páginas internas
├── modules/
│   ├── auth/                  # login, register, logout
│   ├── profile/               # Perfil (actualizar datos y foto)
│   ├── calendar/              # Calendario + API de cumpleaños y saludos
│   ├── comments/              # Me gusta y respuestas comunes de comentarios
│   ├── news/                  # Noticias (crear y comentar)
│   ├── posts/                 # Publicaciones de la comunidad (estados, me gusta y comentarios)
│   ├── users/                 # Directorio de usuarios activos (con buscador)
│   └── admin/                 # Gestión de usuarios y configuración de módulos
├── .env / .env.example
├── .htaccess
├── composer.json
├── schema.sql
└── index.php                  # Landing / redirección
```

---

## 🔐 Seguridad incluida

- **PDO con prepared statements** en todas las consultas (anti SQL-injection).
- **`password_hash()` / `password_verify()`** para contraseñas.
- **`session_regenerate_id()`** tras el login.
- **Middleware** que bloquea toda página interna sin sesión y a usuarios inactivos.
- **CSRF** en formularios y peticiones `fetch` (cabecera `X-CSRF-Token`).
- Escape de salida con `htmlspecialchars` (anti XSS).
- Validación real de MIME de las imágenes subidas (máx. 2 MB).
- Borrado automático (`unlink`) de la foto anterior al actualizar el perfil.
- Protección del `.env` y desactivación de listado de directorios vía `.htaccess`.


clave de mysql en producion
namedb:u416425444_monchomania
userdb:u416425444_moncho
pass :  %%Ww3$WtL