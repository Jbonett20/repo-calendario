# Design

## Context

La aplicación usa PHP con PDO y MySQL/MariaDB. El acceso a módulos se muestra mediante `includes/navbar.php`, los permisos por rol se guardan en `modulos` y `permisos_modulos`, y las rutas internas usan `includes/auth_middleware.php`; las pantallas administrativas llaman a `require_admin()`. El esquema inicial está en `schema.sql`. El calendario consulta los usuarios y no debe incorporar las tablas de Kid Escolar.

Ver `proposal.md` para la motivación y `specs/kid-escolar/spec.md` para el contrato funcional.

## Goals / Non-Goals

**Goals:**
- Integrar el nuevo módulo con los patrones existentes de autenticación, permisos, CSRF, PDO y navegación.
- Guardar configuración, inscripción del adulto y menores relacionados de forma consistente y consultable.
- Mantener restringidos los datos personales y facilitar el conteo por grado.
- Entregar un video MP4 útil y seguro, grabado en una instancia de demostración.

**Non-Goals:**
- Crear cuentas o perfiles para menores.
- Publicar o importar los cumpleaños de los menores al calendario.
- Añadir cobros, aprobación de inscripciones, notificaciones o exportaciones no solicitadas.
- Cambiar los criterios existentes para crear cuentas.

## Decisions

1. **Mantener el acceso por el sistema de módulos existente.** Registrar `kid-escolar` en `modulos` y sus permisos para ambos roles; el superadministrador conserva acceso administrativo y el permiso del usuario normal controla su enlace. La fecha y el estado de inscripción se verifican también en servidor en cada acceso y envío: ocultar un enlace no protege una URL directa. Se evita crear un segundo mecanismo general de roles.

2. **Guardar configuración e inscripciones en tablas separadas dentro de `schema.sql`.** Añadir una fila de configuración identificable y tablas relacionadas para la inscripción del adulto (FK a `usuarios`, número de identificación, confirmación de responsabilidad y marcas de tiempo) y sus menores (identificación, nombre, apellidos, fecha de nacimiento y grado). El número de menores se deriva de las filas relacionadas, evitando conteos duplicados. Las claves foráneas preservan la relación y la configuración no se borra al cerrar el periodo.

   La identificación infantil es obligatoria y tendrá una restricción `UNIQUE` en la tabla de menores para impedir duplicados en cualquier inscripción, incluso si dos envíos simultáneos superan una comprobación previa de aplicación. Además, `id_usuario` será único en las inscripciones: cada cuenta puede enviar una sola inscripción, con todos sus menores juntos. Ambas reglas se respaldan con índices únicos en base de datos. Se almacenarán las identificaciones como texto para conservar ceros iniciales. Un conflicto de unicidad cancela la transacción completa y genera un mensaje claro.

   El catálogo de grados será ordenado y estable: transición y grados 1.º a 11.º; el administrador elige los extremos del rango. Los valores del formulario y del servidor se validan contra el catálogo y el rango guardado, no contra valores libres enviados por el navegador.

3. **Vincular al adulto con la sesión, no con campos editables.** Usar la cuenta ya autenticada de la plataforma; Kid Escolar no crea usuarios, sesiones ni contraseñas. Tomar ID, nombre y apellidos de `current_user()`; solicitar el número de identificación porque `usuarios` actualmente no tiene ese dato. Solicitar y validar en el servidor la identificación de cada menor. Cada cuenta tendrá una sola inscripción; guardar la identificación del adulto y todas las filas infantiles en una transacción PDO: cualquier dato inválido, identificación repetida, segundo envío o error de escritura cancela la operación completa.

4. **Dejar los nacimientos infantiles fuera del calendario.** El calendario existente trabaja con `usuarios.fecha_nacimiento`; los menores viven exclusivamente en las tablas nuevas. No se modificarán las consultas de cumpleaños para unirlas con Kid Escolar.

5. **Proteger gestión y lectura de datos.** Aplicar `require_admin()` en las pantallas administrativas, middleware en las pantallas autenticadas, tokens CSRF en cambios y formularios, consultas preparadas y escape de salida. Los usuarios solo envían datos asociados a su propia sesión; nunca determinan el ID del adulto por un campo del formulario.

6. **Actualizar el esquema sin borrar datos existentes.** Incluir las definiciones de Kid Escolar en `schema.sql` para instalaciones nuevas y facilitar una aplicación aditiva de esas mismas definiciones para instalaciones existentes. No volver a importar el archivo completo en una base poblada: su sección actual de `DROP TABLE` reconstruye tablas y podría borrar datos.

7. **Crear el tutorial con datos ficticios.** Grabar en MP4 un recorrido por registro de cuenta, inicio de sesión y Kid Escolar. Explicar las reglas reales del nombre de usuario (3–50 caracteres; letras ASCII y números, con punto, guion o guion bajo; sin espacios, tildes ni ñ), el mínimo de 18 años y contraseña de 6 caracteres, comprobados en `modules/auth/register.php`. No mostrar credenciales, datos reales ni secretos de configuración.

## Risks / Trade-offs

- [La configuración de permisos puede ocultar un enlace pero dejar accesible una URL directa] → Comprobar autorización, estado y periodo en cada endpoint del módulo.
- [Una inscripción con varios menores puede quedar incompleta si falla una fila o hay una identificación duplicada] → Aplicar una restricción única en la base de datos y escribir el adulto y todos sus menores en una sola transacción.
- [La importación completa de `schema.sql` puede eliminar datos de instalaciones existentes] → Documentar el paso aditivo y respaldar antes de cualquier cambio de base.
- [Datos infantiles y número de identificación son información personal] → Limitar su lectura al superadministrador, minimizar campos y no exponerlos en calendario ni en logs o material de demostración.
- [El tutorial puede diferir de la versión desplegada] → Grabar contra la versión validada y volver a capturarlo si cambia el flujo.

## Migration Plan

1. Añadir a `schema.sql` las tablas y semillas para instalación nueva, cuidando el orden de claves foráneas y las reglas de recreación del esquema.
2. Para una instalación existente, respaldar la base de datos y aplicar solamente las sentencias aditivas de Kid Escolar incluidas en `schema.sql`; no reimportar el archivo entero. Si una versión previa ya creó la tabla de inscripciones sin unicidad por usuario, resolver duplicados antes de agregar el índice único.
3. Desplegar las páginas PHP y comprobar permisos, fechas y formulario en una base de pruebas antes de habilitar el módulo.
4. Dejar Kid Escolar oculto hasta configurar texto, fechas y rango de grados; revisar una inscripción de prueba y su consulta administrativa.
5. Publicar el MP4 una vez validado el flujo.
6. Para revertir, ocultar y deshabilitar el módulo primero. No borrar las tablas con inscripciones sin una decisión explícita de retención y respaldo.
