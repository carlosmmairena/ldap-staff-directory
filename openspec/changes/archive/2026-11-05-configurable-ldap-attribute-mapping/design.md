# Design

## Context

- `LDAP_ED_Connector` (`includes/class-ldap-connector.php`) tiene fijos `displayname`, `mail`, `title`, `department`, `telephonenumber`, `objectClass=person` y `userAccountControl`. Solo `extension_attr` es configurable.
- `ldap_get_entries()` devuelve nombres de atributo en minúscula; la clave de lectura debe normalizarse.
- Los nombres de atributo se interpolan en filtros LDAP (`(mail=*)`, `(department=*)`, `(!(department=X))`): `ldap_escape()` protege valores, no nombres.
- Settings en `ldap_ed_settings`, guardado por pestaña (`class-admin.php` `sanitize_settings`); la pestaña Campos solo purga caché si cambió `extension_attr`.
- Los specs principales usan encabezados delta; ver Riesgos.

## Goals / Non-Goals

**Goals:**
- Atributo LDAP configurable por campo y por filtro, con defaults de AD que no cambian el comportamiento actual.
- Validación que impida inyección en filtros.
- Plantillas AD/OpenLDAP y advertencia para `exclude_disabled`.

**Non-Goals:**
- Múltiples atributos por campo, autodetección de esquema, mapeo de valores (ver proposal).

## Decisions

1. **Estructura de datos.** `attr_map` (array asociativo) con claves `name, email, title, department, phone, extension`, más `filter_object_class` y `filter_disabled`. El atributo de email del filtro reutiliza `attr_map['email']`. *Alternativa descartada:* una opción por atributo; más ruido en `ldap_ed_settings` y en purga.
2. **Defaults centralizados.** Una función `ldap_ed_default_attr_map()` es la única fuente de defaults; la usan el conector, el admin y la plantilla "AD". Así un `attr_map` ausente o parcial se completa por clave.
3. **Compatibilidad `extension_attr`.** Al resolver el mapa: `attr_map['extension']` si existe, si no `extension_attr`, si no `ipPhone`. Al guardar se escribe solo `attr_map` y se elimina `extension_attr`. Sin migración en `plugins_loaded`, sin escritura en lectura.
4. **Validación.** `ldap_ed_sanitize_attr_name()`: `sanitize_text_field` + regex `^[A-Za-z][A-Za-z0-9-]*(;[A-Za-z0-9-]+)*$`; si falla, devuelve el default de esa clave. `filter_disabled` usa `^[A-Za-z][A-Za-z0-9-]*(:[0-9.]+)?:?=[A-Za-z0-9]+$`. Validación al guardar y de nuevo en el conector (defensa en profundidad, porque el conector recibe settings crudos).
5. **Lectura.** `get_users()` pide los atributos del mapa y lee con `strtolower()`. `name` = mapa o `cn`. Filtros: `build_person_filter()` toma atributo de email, de departamento y `objectClass` del mapa, y `filter_disabled` entra tal cual (ya validado, sin escape de valor porque no hay entrada de usuario en los valores).
6. **Purga.** En `sanitize_settings()` se compara el mapa y los filtros nuevos contra los guardados; cualquier diferencia → `purge()`. Cambia la regla de `extension_attr` por la general.
7. **UI.** En Campos: input de atributo bajo cada checkbox (patrón de reveal de Extensión ya existente); botones "Active Directory"/"OpenLDAP" (JS vanilla, rellenan inputs); acordeón avanzado para filtros. Advertencia con `aria-live` cuando `exclude_disabled` está activo y el filtro es el de AD. Tokens de `.interface-design/system.md`.
8. **Plantilla OpenLDAP.** `name=cn`, `email=mail`, `title=title`, `department=departmentNumber`, `phone=telephoneNumber`, `extension=ipPhone`, `objectClass=inetOrgPerson`, `filter_disabled` vacío. Vacío = sin filtro de deshabilitado; con `exclude_disabled` activo la cláusula se omite y se muestra advertencia.

### Flujo de guardado

```
Campos form ──► sanitize_settings()
   ├─ por clave: sanitize_attr_name() ──inválido──► default
   ├─ comparar con guardado ──cambió?──► purge()
   └─ guardar attr_map (quitar extension_attr)
Búsqueda ──► resolve_attr_map(settings) ──► ldap_search(attrs, filter)
```

## Risks / Trade-offs

- **Specs principales con encabezados delta:** el archivado de deltas MODIFIED sobre `extension-field`, `department-exclusion` y `admin-settings-tabs` será rechazado hasta normalizar sus encabezados (`## Requirements`). Mitigación: tarea previa al archivado.
- **Filtro de deshabilitado libre:** aunque validado por regex, un filtro incorrecto puede ocultar a todos. Mitigación: la prueba de conexión muestra el conteo.
- **Atributo inexistente:** campos vacíos sin error visible. Mitigación: texto de ayuda; ya es el comportamiento de `extension`.
- **Purga más frecuente** al probar plantillas: aceptable, la caché se regenera.
