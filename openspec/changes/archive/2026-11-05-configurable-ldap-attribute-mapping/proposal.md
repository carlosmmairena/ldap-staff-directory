# Proposal

## Why

El conector LDAP tiene fijos los nombres de atributo del esquema de Active Directory (`displayname`, `mail`, `title`, `department`, `telephonenumber`, `objectClass=person`, `userAccountControl`). En OpenLDAP y otros servicios el esquema difiere (p. ej. `departmentNumber`/`ou` en vez de `department`, sin `userAccountControl`), así que el directorio sale vacío o los filtros quedan inertes. Solo `extension` ya es configurable (`extension_attr`).

## What Changes

- Nuevo setting `attr_map` con el atributo LDAP de cada campo: `name`, `email`, `title`, `department`, `phone`, `extension`. Defaults = valores actuales de AD (sin cambio de comportamiento al actualizar).
- Inputs de atributo en la pestaña "Campos", junto a cada checkbox de "Campos a mostrar" (mismo patrón de reveal que Extensión).
- Atributos de filtro configurables en un acordeón "Configuración avanzada" de la pestaña "Campos": atributo de email del filtro `(mail=*)`, `objectClass` de persona, y la regla de usuario deshabilitado.
- `exclude_disabled` pasa a ser configurable: filtro de deshabilitado editable (default AD: `userAccountControl:1.2.840.113556.1.4.803:=2`); con OpenLDAP el admin ve una advertencia de que la opción no aplica con el filtro por defecto.
- Plantillas rápidas "Active Directory" / "OpenLDAP" que rellenan los inputs (sin guardar).
- Validación estricta de cada nombre de atributo al guardar (`^[A-Za-z][A-Za-z0-9-]*(;[A-Za-z0-9-]+)*$`); inválido = se conserva el default. Los nombres se interpolan en filtros LDAP, por lo que la validación es obligatoria.
- `extension_attr` migra a `attr_map['extension']`; se lee el valor legado como fallback hasta que se guarde de nuevo.
- `cn` queda como respaldo fijo del campo `name`.
- Guardar cualquier atributo cambiado purga la caché (`purge()`).
- Cambio user-facing: sugerido bump de versión a 1.5.0 (`LDAP_ED_VERSION` + Stable tag).

## Non-goals

- Soporte de múltiples atributos por campo (concatenación/coalescing distinto del respaldo `cn`).
- Mapeos por valor (traducir valores de atributo) o atributos nuevos como foto.
- Autodetección del esquema del servidor.
- Cambiar autenticación/bind o la lógica de paginación.

## Capabilities

### New Capabilities
- `ldap-attribute-mapping`: setting `attr_map` y atributos de filtro, validación, plantillas AD/OpenLDAP, lectura en el conector y purga de caché.

### Modified Capabilities
- `extension-field`: `extension_attr` pasa a `attr_map['extension']` con compatibilidad hacia atrás.
- `department-exclusion`: los filtros de exclusión usan el atributo de departamento configurado, no `department` fijo.
- `admin-settings-tabs`: la pestaña "Campos" incorpora los inputs de atributo y el acordeón avanzado; `exclude_disabled` usa filtro configurable.

## Impact

- Código: `includes/class-ldap-connector.php` (atributos, `build_person_filter`, `get_users`, `get_departments`), `includes/class-admin.php` (sanitize, render, purga), `admin/js` y `admin/css`, `uninstall.php` (sin cambio de claves; sigue borrando `ldap_ed_settings`), `readme.txt`/`LDAP_ED_VERSION`.
- Caché: cambio de cualquier atributo de `attr_map` o de filtro → `purge()` (transient + stale), porque altera qué se pide a LDAP; sin cambios → no purga.
- Sin dependencias nuevas. Rama: `feat/configurable-ldap-attribute-mapping`.
