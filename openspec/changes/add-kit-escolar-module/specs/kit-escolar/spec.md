# Spec Delta

## Purpose

Kit Escolar administra las inscripciones de menores a cargo de usuarios de la comunidad, con disponibilidad y grados configurados por el superadministrador y sin exponer los cumpleaños infantiles en el calendario público.

## ADDED Requirements

### Requirement: El superadministrador configura Kit Escolar
El sistema MUST permitir al superadministrador editar el texto informativo, activar u ocultar el módulo, definir las fechas de apertura y cierre de inscripciones y establecer los grados habilitados. El sistema MUST rechazar configuraciones con fechas invertidas o un rango de grados inválido.

#### Scenario: Configuración válida
- **WHEN** el superadministrador guarda texto, estado, fechas y rango de grados válidos
- **THEN** el sistema conserva esa configuración y la aplica a la disponibilidad y opciones del formulario

#### Scenario: Configuración inválida
- **WHEN** el superadministrador intenta guardar una fecha final anterior a la inicial o un rango de grados inválido
- **THEN** el sistema informa el error y no reemplaza la configuración válida existente

### Requirement: Disponibilidad de Kit Escolar
El sistema MUST mostrar Kit Escolar a los usuarios normales solo cuando esté habilitado y la fecha actual esté dentro del periodo configurado, incluidos sus extremos. El sistema MUST impedir el envío de nuevas inscripciones fuera de ese periodo, aunque se intente acceder directamente al formulario.

#### Scenario: Módulo disponible
- **WHEN** el módulo está habilitado y la fecha actual está dentro del periodo configurado
- **THEN** un usuario autenticado puede abrir el módulo y ver el texto informativo del superadministrador

#### Scenario: Módulo oculto o fuera del periodo
- **WHEN** el módulo está deshabilitado o la fecha actual está fuera del periodo configurado
- **THEN** el usuario normal no ve el acceso y no puede enviar una inscripción nueva

### Requirement: Inscripción de menores a cargo
El sistema MUST permitir que un usuario autenticado confirme ser padre, madre o responsable, capture obligatoriamente su identificación y registre una sola vez la cantidad indicada de menores con identificación, nombre, apellidos, fecha de nacimiento y grado habilitado. La identificación de cada menor MUST ser única entre todas las inscripciones y cada cuenta MUST tener como máximo una inscripción. El nombre del adulto MUST proceder de su cuenta y no podrá ser reemplazado desde este formulario. Kit Escolar MUST usar la cuenta autenticada existente y MUST NOT crear cuentas, sesiones ni contraseñas para los menores.

#### Scenario: Inscripción válida
- **WHEN** un usuario autenticado confirma que es responsable, proporciona su identificación y completa los datos de cada menor con identificación única y grados permitidos
- **THEN** el sistema guarda la inscripción vinculada a la cuenta y conserva la cantidad y los datos de menores enviados

#### Scenario: El usuario ya se inscribió
- **WHEN** una cuenta que ya tiene una inscripción intenta enviar el formulario nuevamente
- **THEN** el sistema rechaza el segundo envío y muestra la inscripción existente sin crear otra

#### Scenario: Usuario no responsable o datos incompletos
- **WHEN** el usuario no confirma ser responsable o falta la identificación o un dato requerido de cualquier menor
- **THEN** el sistema no guarda la inscripción e informa qué dato debe corregirse

#### Scenario: Identificación de menor duplicada
- **WHEN** se envía una identificación infantil que ya existe en otra inscripción, incluyendo otra fila del mismo formulario
- **THEN** el sistema informa que el menor ya está registrado y no guarda ninguna parte de la nueva inscripción

#### Scenario: Grado no habilitado
- **WHEN** se envía un grado que no está dentro del rango configurado, incluso mediante una solicitud manipulada
- **THEN** el sistema rechaza la inscripción y no guarda datos parciales

### Requirement: Privacidad de nacimientos infantiles
El sistema MUST mantener las fechas de nacimiento registradas en Kit Escolar fuera de las fuentes de datos y vistas del calendario de cumpleaños.

#### Scenario: Consulta del calendario
- **WHEN** se consultan los cumpleaños del calendario
- **THEN** solo se muestran los cumpleaños de usuarios que ya están incluidos en el calendario y nunca los menores registrados en Kit Escolar

### Requirement: Consulta administrativa de inscripciones
El sistema MUST permitir exclusivamente al superadministrador consultar todas las inscripciones guardadas, ver los datos asociados del adulto y el detalle de sus menores, y obtener un conteo de menores por grado. Cerrar el periodo o deshabilitar el módulo MUST NOT borrar las inscripciones existentes.

#### Scenario: Superadministrador consulta los registros
- **WHEN** el superadministrador abre la gestión de Kit Escolar
- **THEN** puede consultar cada inscripción, la identificación y nombre de la cuenta responsable, la identificación y detalle de menores, y los conteos por grado

#### Scenario: Usuario normal intenta consultar la administración
- **WHEN** un usuario sin rol de superadministrador abre directamente una ruta administrativa de Kit Escolar
- **THEN** el sistema deniega el acceso sin revelar datos de inscripciones

#### Scenario: Inscripciones existentes tras el cierre
- **WHEN** termina el periodo de inscripción o se deshabilita el módulo
- **THEN** se bloquean nuevas inscripciones y el superadministrador conserva acceso a los registros anteriores
