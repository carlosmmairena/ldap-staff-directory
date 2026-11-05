## MODIFIED Requirements

### Requirement: Extension attribute setting
El sistema SHALL permitir al administrador configurar el nombre del atributo LDAP del que se leerá la extensión telefónica como parte del mapeo de atributos por campo (clave `extension`). El valor por defecto SHALL ser `ipPhone` y SHALL validarse con la regla estricta de nombres de atributo. Para instalaciones con `extension_attr` guardado y sin mapeo nuevo, el sistema SHALL usar el valor legado como atributo de `extension` hasta el siguiente guardado de la pestaña Campos. El input SHALL revelarse únicamente cuando el checkbox "Extensión" está marcado y SHALL conservar su valor aunque esté oculto.

#### Scenario: Admin guarda atributo por defecto
- **WHEN** el admin accede por primera vez a la pestaña Campos sin haber configurado la extensión
- **THEN** el input, una vez revelado, muestra `ipPhone`

#### Scenario: Admin guarda atributo custom
- **WHEN** el admin escribe `extensionAttribute1` y guarda
- **THEN** el plugin usa `extensionAttribute1` en las búsquedas subsiguientes

#### Scenario: Admin guarda atributo vacío
- **WHEN** el admin borra el valor y guarda
- **THEN** el sistema usa `ipPhone`

#### Scenario: Compatibilidad con extension_attr legado
- **GIVEN** un sitio con `extension_attr = extensionAttribute1` y sin mapeo guardado
- **WHEN** se ejecuta una búsqueda
- **THEN** la extensión se lee de `extensionAttribute1`

#### Scenario: Purge de caché al cambiar atributo
- **WHEN** el admin guarda un nuevo atributo de extensión
- **THEN** la caché LDAP se purga (transient + stale)

#### Scenario: Campo oculto cuando Extensión no está marcada
- **WHEN** el checkbox "Extensión" no está marcado
- **THEN** el input no se muestra

#### Scenario: Campo se revela al marcar Extensión
- **WHEN** el admin marca "Extensión"
- **THEN** el input aparece sin recargar la página

#### Scenario: Valor guardado se conserva aunque el campo esté oculto
- **WHEN** el admin desmarca "Extensión" teniendo un atributo custom guardado y guarda
- **THEN** el atributo no se pierde ni se resetea a `ipPhone`
