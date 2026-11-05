# ldap-attribute-mapping Specification

## Purpose
Permitir al administrador definir desde la UI el nombre del atributo LDAP que alimenta cada campo del directorio y los atributos usados en los filtros de búsqueda, para que el plugin funcione con OpenLDAP y otros servicios además de Active Directory.

## Requirements

### Requirement: Mapeo de atributo por campo
El sistema SHALL permitir configurar el atributo LDAP de cada campo `name`, `email`, `title`, `department`, `phone` y `extension` en la pestaña "Campos", junto al checkbox del campo correspondiente. Los valores por defecto SHALL ser `displayName`, `mail`, `title`, `department`, `telephoneNumber` e `ipPhone`. El campo `name` SHALL usar `cn` como respaldo fijo cuando el atributo configurado está ausente o vacío. La comparación de nombres de atributo SHALL ser insensible a mayúsculas.

#### Scenario: Instalación existente sin mapeo guardado
- **GIVEN** un sitio actualizado que nunca guardó el mapeo
- **WHEN** se ejecuta una búsqueda
- **THEN** se usan los atributos por defecto de Active Directory y el resultado es idéntico al anterior

#### Scenario: Departamento desde atributo alterno
- **GIVEN** el admin configura `departmentNumber` para `department`
- **WHEN** se ejecuta una búsqueda
- **THEN** el departamento de cada empleado se toma de `departmentNumber`

#### Scenario: Nombre con respaldo
- **GIVEN** una entrada sin el atributo configurado para `name`
- **WHEN** se lee la entrada
- **THEN** el nombre se toma de `cn`

#### Scenario: Atributo inexistente en el servidor
- **WHEN** un atributo configurado no existe en el esquema del servidor
- **THEN** el campo queda vacío para todos los empleados y el directorio se renderiza sin errores

### Requirement: Validación estricta de nombres de atributo
Cada nombre de atributo guardado SHALL cumplir `^[A-Za-z][A-Za-z0-9-]*(;[A-Za-z0-9-]+)*$` tras sanitizar con `sanitize_text_field()`. Un valor vacío o inválido SHALL reemplazarse por el valor por defecto de ese campo. Ningún valor guardado SHALL contener paréntesis, `*`, `=`, `&`, `|`, `!`, `\` ni espacios.

#### Scenario: Valor con sintaxis de filtro
- **WHEN** el admin guarda `mail)(uid=*` como atributo
- **THEN** se descarta y se conserva el valor por defecto

#### Scenario: Valor vacío
- **WHEN** el admin deja vacío un atributo y guarda
- **THEN** se usa el valor por defecto de ese campo

#### Scenario: Opciones de atributo
- **WHEN** el admin guarda `telephoneNumber;lang-es`
- **THEN** se acepta el valor tal cual

### Requirement: Atributos de filtro configurables
La pestaña "Campos" SHALL incluir un acordeón "Configuración avanzada" con tres ajustes de filtro: atributo de email requerido (por defecto `mail`), `objectClass` de persona (por defecto `person`) y filtro de cuenta deshabilitada (por defecto `userAccountControl:1.2.840.113556.1.4.803:=2`). El atributo de email requerido SHALL ser el mismo que el campo `email`. El `objectClass` SHALL validarse con la misma expresión de nombre de atributo. El filtro de cuenta deshabilitada SHALL validarse con `^[A-Za-z][A-Za-z0-9-]*(:[0-9.]+)?:?=[A-Za-z0-9]+$` y, si es inválido, usarse el default.

#### Scenario: OpenLDAP con objectClass inetOrgPerson
- **GIVEN** el admin configura `inetOrgPerson` como objectClass de persona
- **WHEN** se ejecuta la búsqueda
- **THEN** el filtro exige `(objectClass=inetOrgPerson)` en lugar de `person`

#### Scenario: Filtro por defecto
- **WHEN** no hay ajustes de filtro guardados
- **THEN** el filtro de búsqueda es idéntico al comportamiento anterior

### Requirement: Advertencia de exclusión de deshabilitados en OpenLDAP
Cuando `exclude_disabled` está activo y el filtro de cuenta deshabilitada es el valor por defecto de Active Directory, la UI SHALL mostrar una advertencia indicando que ese atributo no existe en OpenLDAP y que la opción puede no tener efecto. La advertencia SHALL ser informativa y no bloquear el guardado.

#### Scenario: Advertencia visible
- **WHEN** el admin activa "Excluir cuentas deshabilitadas" y mantiene el filtro por defecto
- **THEN** se muestra la advertencia junto al control

#### Scenario: Filtro personalizado
- **WHEN** el admin configura un filtro de deshabilitado propio (con una forma admitida por la validación)
- **THEN** no se muestra la advertencia

### Requirement: Plantillas rápidas Active Directory y OpenLDAP
La UI SHALL ofrecer dos plantillas, "Active Directory" y "OpenLDAP", que rellenan los inputs de atributo y de filtro con valores predefinidos. Aplicar una plantilla SHALL modificar solo los inputs en el navegador y NO SHALL guardar nada hasta que el admin pulse el botón de guardado de la pestaña.

#### Scenario: Aplicar plantilla OpenLDAP
- **WHEN** el admin pulsa "OpenLDAP"
- **THEN** los inputs se rellenan con valores de OpenLDAP (p. ej. `cn`, `mail`, `title`, `departmentNumber`, `telephoneNumber`, `inetOrgPerson`) sin guardar

#### Scenario: Plantilla sin guardar
- **WHEN** el admin aplica una plantilla y abandona la página sin guardar
- **THEN** los ajustes guardados no cambian

### Requirement: Purga de caché al cambiar atributos
Guardar la pestaña "Campos" con cualquier atributo de campo o de filtro distinto del guardado previamente SHALL purgar la caché LDAP (transient y stale). Guardar sin cambios en atributos NO SHALL purgarla.

#### Scenario: Cambio de atributo purga
- **WHEN** el admin cambia el atributo de `title` y guarda
- **THEN** la caché se purga

#### Scenario: Sin cambio de atributos
- **WHEN** el admin guarda cambiando solo `per_page`
- **THEN** la caché no se purga

### Requirement: Restricciones de seguridad al guardar
Guardar atributos SHALL requerir `manage_options` y el nonce de la Settings API. Los valores renderizados en inputs SHALL escaparse con `esc_attr()` y los textos de la UI con `esc_html__()`.

#### Scenario: Usuario sin permiso
- **WHEN** un usuario sin `manage_options` intenta guardar los ajustes
- **THEN** la operación es rechazada y no se modifica ningún atributo
