## MODIFIED Requirements

### Requirement: Exclusión aplicada en el filtro de búsqueda LDAP
`LDAP_ED_Connector::get_users()` SHALL incorporar al filtro de búsqueda una cláusula `(!(<atributo de departamento>=<valor escapado>))` por cada valor en `excluded_departments`, y una cláusula `(<atributo de departamento>=*)` cuando `exclude_no_department` es `'1'`, de modo que los empleados excluidos nunca sean devueltos por el servidor LDAP. `<atributo de departamento>` SHALL ser el atributo configurado para el campo `department` (por defecto `department`). El descubrimiento de departamentos SHALL leer ese mismo atributo.

#### Scenario: Departamento excluido no aparece en resultados
- **WHEN** `excluded_departments` contiene `["RRHH"]` y se ejecuta `get_users()`
- **THEN** ningún empleado con ese departamento está presente en el array devuelto ni en la caché

#### Scenario: Exclusión de empleados sin departamento
- **WHEN** `exclude_no_department` es `'1'`
- **THEN** el filtro exige el atributo de departamento configurado presente

#### Scenario: Valor de departamento con caracteres especiales de filtro LDAP
- **WHEN** un valor en `excluded_departments` contiene paréntesis, `*` o `\`
- **THEN** el valor se escapa con `ldap_escape( $valor, '', LDAP_ESCAPE_FILTER )`

#### Scenario: Sin exclusiones configuradas
- **WHEN** `excluded_departments` está vacío y `exclude_no_department` es `'0'`
- **THEN** el filtro de búsqueda es idéntico al comportamiento previo

#### Scenario: Atributo de departamento personalizado
- **GIVEN** el atributo de departamento es `departmentNumber` y `excluded_departments` contiene `["42"]`
- **WHEN** se ejecuta `get_users()`
- **THEN** el filtro contiene `(!(departmentNumber=42))`
