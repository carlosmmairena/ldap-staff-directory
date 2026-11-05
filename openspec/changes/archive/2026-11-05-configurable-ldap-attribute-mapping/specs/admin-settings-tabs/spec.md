## MODIFIED Requirements

### Requirement: Reagrupación de campos por pregunta que responden
El campo `port` SHALL ser un campo principal de la pestaña Conexión. El campo `exclude_disabled` SHALL ser un campo principal de la pestaña Empleados. El acordeón "Configuración avanzada" de Conexión SHALL contener únicamente `verify_ssl` y `ca_cert`. La pestaña Campos SHALL contener el mapeo de atributos por campo y un acordeón "Configuración avanzada" con los atributos de filtro.

#### Scenario: Port visible sin expandir avanzado
- **WHEN** el admin abre la pestaña Conexión
- **THEN** el campo Port es visible sin expandir "Configuración avanzada"

#### Scenario: Exclude Disabled vive en Empleados
- **WHEN** el admin abre la pestaña Empleados
- **THEN** el checkbox "Excluir cuentas deshabilitadas" aparece junto a los demás filtros de empleados

#### Scenario: Atributos de filtro en Campos
- **WHEN** el admin abre la pestaña Campos y expande "Configuración avanzada"
- **THEN** ve los atributos de filtro (email, objectClass, deshabilitado)

---

### Requirement: Purga de caché escopeada por pestaña
Guardar la pestaña Conexión o Empleados SHALL purgar la caché (transient + stale). Guardar la pestaña Campos SHALL purgar la caché únicamente cuando cambió algún atributo del mapeo o de los filtros; el resto de los campos de Campos (`fields`, `per_page`, `enable_search`, `department_order`, `cache_ttl`) NO SHALL disparar purga.

#### Scenario: Guardar Conexión purga caché
- **WHEN** el admin guarda la pestaña Conexión
- **THEN** la caché LDAP se purga

#### Scenario: Guardar Campos sin cambiar extension_attr no purga
- **WHEN** el admin guarda Campos habiendo cambiado solo `per_page`
- **THEN** la caché no se purga

#### Scenario: Guardar Campos cambiando extension_attr sí purga
- **WHEN** el admin guarda Campos habiendo cambiado cualquier atributo de campo o de filtro
- **THEN** la caché se purga
