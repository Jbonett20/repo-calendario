# Tasks

## 1. Base de datos y despliegue

- [x] 1.1 Añadir a `schema.sql` las tablas de configuración, inscripciones y menores con claves foráneas, índices únicos para identificación infantil y una inscripción por usuario, y semillas de módulo/permisos; verificar la importación completa y la aplicación aditiva.
- [x] 1.2 Documentar en `README.md` cómo aplicar el cambio a instalaciones nuevas y existentes sin reimportar el esquema destructivo, incluida la migración del índice único por usuario.

## 2. Configuración y acceso del módulo

- [x] 2.1 Crear la gestión administrativa de Kid Escolar para editar texto, fechas y rango transición–11.º; validar entradas y protegerla con `require_admin()` y CSRF, y verificar rechazo de rangos/fechas inválidos.
- [x] 2.2 Integrar Kid Escolar con `modulos`, `permisos_modulos` y la navegación; usar el interruptor de módulos existente como estado visible/activo, y comprobar que el enlace y las rutas respetan ese estado y las fechas.

## 3. Inscripción de usuarios

- [x] 3.1 Crear la vista de inscripción para usuarios autenticados; mostrar el nombre del adulto desde la sesión, exigir confirmación de responsabilidad e identificación del adulto, y generar campos para la cantidad indicada de menores, incluida su identificación obligatoria.
- [x] 3.2 Guardar en una transacción una única inscripción por cuenta con todos sus menores; validar campos, identificaciones duplicadas, fechas y grados en servidor, y verificar reenvíos y fallos sin datos parciales.
- [x] 3.3 Verificar que la inscripción no crea cuentas infantiles, bloquea segundos envíos, funciona solo durante la ventana activa, respeta permisos y no expone nacimientos en el calendario.

## 4. Consulta del superadministrador

- [x] 4.1 Crear el listado y detalle administrativo de inscripciones, con identificaciones y datos del responsable y menores, y conteos por grado; verificar acceso exclusivo del superadministrador y persistencia de consultas tras cerrar el periodo.

## 5. Validación integrada y tutorial

- [x] 5.1 Ejecutar `php -l` sobre los PHP nuevos y modificados, importar/aplicar el esquema en una base de prueba y completar pruebas de inscripción, configuración, seguridad y calendario; corregir cualquier fallo antes de grabar.
- [x] 5.2 Grabar y entregar un MP4 usando datos ficticios que explique crear cuenta, iniciar sesión y completar Kid Escolar; incluir las reglas vigentes de usuario (sin espacios, tildes ni ñ; admite letras ASCII, números, punto, guion y guion bajo), edad mínima y contraseña, y verificar que el video se reproduce y no revela datos reales.
