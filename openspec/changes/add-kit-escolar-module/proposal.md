# Proposal

## Why

La plataforma no tiene una forma controlada de registrar hijos o menores a cargo ni de contar las inscripciones escolares. Kit Escolar permitirá recoger esa información durante un periodo definido, sin mezclar los cumpleaños de los menores con los cumpleaños visibles en el calendario.

## What Changes

- Incorporar Kit Escolar como módulo activable por el superadministrador, con instrucciones editables, fechas de apertura y cierre, estado activo/inactivo y rango de grados habilitados.
- Permitir a usuarios autenticados que confirmen ser padres o responsables inscribir una sola vez uno o más menores, guardando los datos del adulto y de cada menor en un registro relacionado. Cada menor tendrá identificación obligatoria y única en el sistema para impedir inscripciones duplicadas.
- Añadir una vista administrativa para consultar inscripciones y el detalle de cada adulto y sus menores.
- Mantener las fechas de nacimiento de los menores fuera del calendario existente.
- Añadir las tablas necesarias al archivo central `schema.sql`.
- Entregar un video MP4 de orientación que muestre el registro de cuenta, inicio de sesión e inscripción en Kit Escolar.

## Capabilities

### New Capabilities
- `kit-escolar`: Configuración, disponibilidad, inscripción de menores a cargo y consulta administrativa de Kit Escolar.

### Modified Capabilities
- Ninguna.

## Impact

- Base de datos MySQL/MariaDB y `schema.sql`.
- Navegación autenticada, control de módulos, middleware y nuevas páginas PHP para usuarios y administración.
- Formularios, validación de servidor, protección CSRF y permisos de superadministrador.
- Pruebas de inscripción, permisos, ventanas de disponibilidad y separación de cumpleaños.
- Grabación de un tutorial MP4 con datos ficticios o de prueba.

## Supuestos

- El nombre y apellidos del adulto se toman de su cuenta autenticada. El esquema actual no contiene número de identificación, por lo que la identificación obligatoria se solicitará en el formulario y se asociará al usuario.
- Cada menor debe tener un número de identificación obligatorio, único entre todos los registros de Kit Escolar; un número ya registrado se rechaza sin guardar datos parciales.
- El formulario solo admite usuarios autenticados que indiquen que son padre, madre o responsable. No se crean cuentas para los menores.
- La cuenta de la plataforma ya existente identifica al adulto; Kit Escolar no crea sesiones, usuarios ni contraseñas nuevas. Cada cuenta puede enviar una sola inscripción, con todos sus menores en un mismo formulario.
- El rango de grados se interpreta como los grados escolares permitidos que configure el administrador; no se presupone que los menores tengan cuentas propias.
- La disponibilidad para nuevas inscripciones requiere que el módulo esté habilitado y que la fecha actual esté dentro del intervalo configurado, incluidos ambos extremos. Al cerrar el periodo, las inscripciones existentes y su consulta administrativa se conservan.
- Los datos de nacimiento de los menores se guardan para la inscripción, pero nunca se exponen a las consultas del calendario de cumpleaños.
