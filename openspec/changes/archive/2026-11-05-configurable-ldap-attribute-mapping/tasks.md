## 1. Núcleo del mapeo

- [x] 1.1 Añadir `ldap_ed_default_attr_map()` y `ldap_ed_sanitize_attr_name()` en `ldap-staff-directory.php` (o include existente), con tests unitarios de la regex (válidos, vacío, inyección `)(uid=*`, opciones `;lang-es`)
- [x] 1.2 Añadir resolución del mapa con compatibilidad `extension_attr` → `attr_map['extension']` y tests

## 2. Conector

- [x] 2.1 `includes/class-ldap-connector.php`: `get_users()` pide y lee los atributos del mapa (claves en minúscula) con `cn` como respaldo de `name`
- [x] 2.2 `build_person_filter()`: usar atributo de email, de departamento, `objectClass` y `filter_disabled` configurados; omitir la cláusula de deshabilitado si está vacío
- [x] 2.3 `get_departments()`: leer el atributo de departamento configurado
- [x] 2.4 Revalidar nombres en el conector (defensa en profundidad)
- [x] 2.5 Tests del conector: defaults idénticos al filtro actual, `departmentNumber`, `inetOrgPerson`, exclusión con atributo personalizado

## 3. Admin: guardado

- [x] 3.1 `includes/class-admin.php` `sanitize_settings()`: guardar `attr_map`, `filter_object_class`, `filter_disabled` con validación; eliminar `extension_attr`
- [x] 3.2 Purgar caché si cambió cualquier atributo o filtro; no purgar por otros campos de Campos
- [x] 3.3 Tests de sanitización y de purga (cambio de `title`, solo `per_page`)

## 4. Admin: UI

- [x] 4.1 Input de atributo bajo cada checkbox de "Campos a mostrar" (reuso del patrón de reveal de Extensión); `esc_attr()` y `__()`
- [x] 4.2 Acordeón "Configuración avanzada" en Campos con email requerido, objectClass y filtro de deshabilitado
- [x] 4.3 Botones de plantilla "Active Directory"/"OpenLDAP" en `admin/js` (sin guardar)
- [x] 4.4 Advertencia `aria-live` para `exclude_disabled` con filtro de AD; estilos en `admin/css` con tokens de `.interface-design/system.md`

## 5. Cierre

- [x] 5.1 Verificar manualmente con el entorno local (openldap-test): plantilla OpenLDAP devuelve empleados y departamentos
- [x] 5.2 Normalizar encabezados de `openspec/specs/{extension-field,department-exclusion,admin-settings-tabs}/spec.md` a `## Requirements` antes de archivar
- [x] 5.3 Bump `LDAP_ED_VERSION` a 1.5.0 y `Stable tag` y changelog en `readme.txt`
- [x] 5.4 Commit sugerido: `feat(admin): configurable LDAP attribute mapping for OpenLDAP compatibility (1.5.0)`
