## Purpose
Permitir mostrar y buscar la extensión telefónica de cada empleado, leída de un atributo LDAP configurable.

## Requirements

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

### Requirement: Lectura del campo extension desde LDAP
El conector LDAP SHALL incluir el atributo configurado en `extension_attr` en cada búsqueda `ldap_search`. El nombre del atributo SHALL normalizarse a minúscula antes de usarse como clave de lectura en el array de entradas LDAP devuelto por `ldap_get_entries()`, dado que PHP normaliza todos los nombres de atributo a minúscula. El resultado SHALL mapearse al key `extension` en el array de usuario devuelto por `get_users()`. Si el atributo no existe en la entrada LDAP o está vacío, el valor SHALL ser una cadena vacía `''`.

#### Scenario: Usuario con extensión presente
- **WHEN** una entrada LDAP tiene el atributo configurado (ej. `ipPhone: 1234`)
- **THEN** el array de usuario incluye `'extension' => '1234'`

#### Scenario: Usuario sin extensión
- **WHEN** una entrada LDAP no tiene el atributo configurado o está vacío
- **THEN** el array de usuario incluye `'extension' => ''`

#### Scenario: Atributo LDAP inexistente en el esquema
- **WHEN** el atributo configurado no existe en el esquema LDAP del servidor
- **THEN** todos los usuarios tendrán `'extension' => ''` y el directorio se renderiza sin errores

#### Scenario: Atributo configurado en camelCase
- **WHEN** el admin configura `extension_attr = 'ipPhone'` (camelCase)
- **THEN** la extensión se visualiza correctamente en el directorio (equivalente a haber escrito `ipphone`)

#### Scenario: Atributo configurado en mayúsculas
- **WHEN** el admin configura `extension_attr = 'IPPHONE'`
- **THEN** la extensión se visualiza correctamente en el directorio

---

### Requirement: Extensión como campo visualizable
El sistema SHALL incluir `extension` en la lista de campos visualizables del directorio. El campo SHALL aparecer en la sección Display del admin junto a `name`, `email`, `title`, `department`, `phone`. El campo SHALL estar desactivado por defecto en instalaciones nuevas y existentes.

#### Scenario: Admin activa el campo extension
- **WHEN** el admin marca el checkbox `extension` en los campos visibles y guarda
- **THEN** las tarjetas del directorio muestran la extensión de los empleados que la tienen

#### Scenario: Admin desactiva el campo extension
- **WHEN** el admin desmarca el checkbox `extension` en los campos visibles y guarda
- **THEN** las tarjetas del directorio no muestran ningún dato de extensión

#### Scenario: Campo extension ausente en datos del usuario
- **WHEN** el campo `extension` está activado pero un usuario tiene extensión vacía
- **THEN** la tarjeta de ese usuario no muestra ningún elemento de extensión (sin espacio en blanco)

---

### Requirement: Renderizado de extensión como texto plano
El sistema SHALL renderizar el valor del campo `extension` como texto plano (elemento `<span class="ldap-extension">`), sin link `tel:` ni ningún otro enlace interactivo. El valor SHALL escaparse con `esc_html()`. El elemento SHALL omitirse completamente si el valor está vacío.

#### Scenario: Renderizado de extensión con valor
- **WHEN** un usuario tiene `extension = '1234'` y el campo está activado
- **THEN** la tarjeta renderiza `<span class="ldap-extension">1234</span>`

#### Scenario: Valor con caracteres especiales
- **WHEN** el valor LDAP contiene `Ext. 1234 <interno>`
- **THEN** el valor es escapado con `esc_html()` y se muestra de forma segura como texto

#### Scenario: Coexistencia con phone
- **WHEN** un usuario tiene `phone = '+506 2234-5678'` y `extension = '1234'` y ambos campos están activos
- **THEN** la tarjeta muestra el link de teléfono y el texto de extensión como elementos separados e independientes

---

### Requirement: Integración con shortcode
El shortcode `[ldap_directory]` SHALL aceptar `extension` como valor válido en el atributo `fields`. El campo SHALL incluirse en `$allowed_fields` del shortcode.

#### Scenario: Shortcode con extension incluida
- **WHEN** se usa `[ldap_directory fields="name,email,phone,extension"]`
- **THEN** el directorio muestra el campo extensión en las tarjetas

#### Scenario: Shortcode sin extension
- **WHEN** se usa `[ldap_directory fields="name,email,phone"]`
- **THEN** el directorio no muestra extensión aunque esté activada en el admin

---

### Requirement: Integración con Elementor
El widget de Elementor SHALL incluir `extension` como opción en el control multi-select de campos visibles.

#### Scenario: Widget Elementor con extension activada
- **WHEN** el usuario activa `extension` en los controles del widget de Elementor
- **THEN** el directorio renderizado por el widget muestra extensiones en las tarjetas

---

### Requirement: Integración con Beaver Builder
El módulo de Beaver Builder SHALL incluir `extension` como opción en el campo `fields_to_show`.

#### Scenario: Módulo BB con extension activada
- **WHEN** el usuario activa `extension` en los controles del módulo Beaver Builder
- **THEN** el directorio renderizado por el módulo muestra extensiones en las tarjetas

---

### Requirement: Búsqueda por extensión
Cuando la búsqueda client-side está activa, el sistema SHALL incluir el valor del campo `extension` en la evaluación de `matchesQuery()` en `directory.js`, de modo que un usuario pueda filtrar tarjetas por número de extensión.

#### Scenario: Búsqueda por número de extensión
- **WHEN** el usuario escribe `1234` en el campo de búsqueda y hay un empleado con `extension = '1234'`
- **THEN** la tarjeta de ese empleado permanece visible y el resto se oculta

#### Scenario: Extensión vacía no afecta la búsqueda
- **WHEN** un usuario tiene extensión vacía y se realiza una búsqueda
- **THEN** el usuario no aparece en resultados de búsquedas por extensión pero sí aparece en búsquedas que coinciden con sus otros campos
