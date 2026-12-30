# Flujo 11 — Flota: categorías, mantenimiento preventivo y préstamos (página 11)

## Categorías y medidor
`vehicles.category`: `TRACTOR` (mulas), `CHASSIS`, `GENERATOR`, `HEAVY`, `LIGHT`. La categoría propone el medidor (`KM`, `HOURS`, `NONE`). Las listas, órdenes, indicadores y reportes de equipos se filtran por categoría; las existencias no, porque no pertenecen a un equipo.

## Planes iniciales
La carga inicial crea el plan "Mantenimiento preventivo" por categoría: cabezales cada 60 días o 5.000 km, **chasis cada 180 días** y **livianos cada 90 días** (solo por días). Son supuestos tomados de las fechas del archivo (los chasis y livianos con fecha de último mantenimiento dan 90 y 206 días entre uno y otro); se ajustan en Planes. Los equipos con "Último mantenimiento" en el archivo parten de esa fecha; los demás, de la fecha de la carga.

## Ficha del equipo
- **Estado operativo** (`operational_status`): operativo o inoperativo, se cambia en la ficha. "En taller" no se guarda: sale de tener una orden abierta, y manda sobre el estado en el tablero.
- **Tipo de motor** (`engine_type_id`): solo para cabezales; al cambiar de categoría se borra. La lista se mantiene en **Catálogos → Tipos de motor** (permiso `manage-engine-types`); uno en uso no se elimina, se desactiva.
- **Número de chasis** (`chassis_number`): opcional.
- **Propiedad** (`ownership`): interno (por defecto) o externo. El mantenimiento de un equipo externo se cobra a su dueño y suma en Finanzas.
- El tablero muestra el estado de la flota a quien puede ver vehículos, con el filtro de categoría.
- La importación por CSV admite las columnas `engine_type`, `chassis_number`, `operational_status` y `ownership`.

## Flujo A — Mantenimiento preventivo
1. La oficina crea un **plan** para **una categoría** o para **un equipo**, por tipo de trabajo, con intervalo en días, en uso (km u horas) o ambos. → `maintenance_plans`.
   - El plan de categoría es una plantilla: genera un plan por cada equipo de la categoría (`template_id`), con sus propias fechas.
   - Un plan propio del equipo para el mismo trabajo **reemplaza** al heredado; si se borra, el equipo vuelve a heredar.
   - Un equipo puede **excluirse** de un plan heredado (`is_excluded`) y puede tener planes adicionales propios.
   - Al crear un equipo o cambiar su categoría se ajustan sus planes heredados.
2. El sistema calcula la **próxima fecha**. Con el parámetro `maintenance_by_usage` apagado (valor inicial, Administración → Configuración) solo cuentan los **días**; encendido, es lo que llegue primero entre días y uso, proyectando el uso con `average_daily_km`. Al cambiar el parámetro se recalculan todos los planes; los intervalos de uso se conservan.
3. El **calendario mensual** resume el mes (realizados, programados, vencidos y sin fecha) y separa en dos pestañas lo **programado**, con lo atrasado primero, y lo **realizado**: órdenes cerradas en el mes que son preventivas, cumplen un plan o hacen un trabajo con plan. El mecánico solo ve las suyas.
4. `alerts:trigger` avisa con anticipación, una vez por ciclo.
5. Al **cerrar una orden** con ese trabajo, el plan queda cumplido y se recalcula. → `service_requests.maintenance_plan_id`.

## Flujo B — Préstamo a terceros
1. La oficina registra el equipo, el **tipo de préstamo** (catálogo; si es un alquiler se pide el **monto**, que suma en Finanzas), el **estado del equipo al salir** (bueno, regular o dañado, con observaciones), a quién se presta, fecha de salida, fecha esperada de regreso y ubicación. → `asset_loans`. Al crear o editar se elige primero el **tipo de vehículo** (categoría), que filtra la lista de equipos; mientras el préstamo está abierto se puede cambiar el equipo, siempre que no tenga otro préstamo abierto.
2. Durante el préstamo agrega **notas de seguimiento**, con ubicación opcional. → `asset_loan_notes`.
3. El sistema avisa cuando está por vencer y cuando venció.
4. Al regresar se registra la fecha de reingreso y el **estado al regresar** (con observaciones); si es peor que el de salida, el detalle del préstamo lo señala. Si vuelve **dañado**, el equipo pasa a **inoperativo** (queda en la bitácora) y se puede registrar el **monto por daños** (`damage_amount`), al devolverlo o después desde el detalle del préstamo; suma en Finanzas. Fin.

## Código
`MaintenanceSchedule`, `TriggerAlerts`, `MaintenanceController`, `AssetLoanController`. Pantallas `/maintenance` y `/asset-loans`.

## Ampliación — ficha técnica, preventivo por horas y préstamos con evidencia
### Ficha técnica
`vehicles.chassis_number` pasó a **`vin`**; se agregan `engine_number` y `model`. La ficha muestra horas actuales, último servicio (`last_service_on/km/hours`) y próximo servicio (`next_service_on`). La importación CSV usa `vin`.

### Preventivo con horas y alerta temprana
- `maintenance_plans`: `interval_hours`, `last_done_hours` y avisos propios `warn_hours`, `warn_km`, `warn_days`. Valores por defecto en `system_settings`: `maintenance_warn_hours`, `maintenance_warn_km`, `maintenance_warn_days`. `maintenance_by_usage` queda **encendido**.
- Cabezales: horas, km y días, gana el primero que se cumpla. Otras categorías: días; usan el medidor solo si el plan no tiene días.
- Alertas: `MaintenanceDue` (aviso anticipado, "faltan 28 h") y `MaintenanceOverdue` ("pasó 5 h del límite"). Van al rol del tipo de alerta y también a la **oficina**. `TriggerAlerts::forVehicle` las recalcula al registrar una lectura. El calendario pinta el aviso anticipado en ámbar.

### Préstamos con evidencia
- **Tipos:** alquiler (con monto) y **Préstamo operativo** (sin monto). Cada uno se elige del catálogo de tipos.
- **Salida (obligatoria):** mínimo **2 fotos** (`asset_loan_photos`, etapa de salida), **lista de revisión** (`loan_checklist_items`, catálogo editable en Catálogos; respuestas en `asset_loan_checklist_answers`, estado bueno/regular/dañado y nota), **firma de quien recibe** (`departure_signature_url`), **empresa receptora** y **hora de salida** (`out_at`). `photos_required` queda en verdadero para ese préstamo.
- **Regreso:** mínimo 2 fotos si `photos_required` (los préstamos anteriores quedan exentos). La ficha compara **salida y regreso lado a lado**: fotos, lista de revisión y firma.
- **Tablero** de equipos fuera: días fuera, pestaña de vencidos y tarjetas de resumen.
- **Alertas:** `LoanDueToday` (el día que vence) y `LoanOverdue`; van al aprobador y a Compras.
- El cobro por daños se mantiene como estaba (flujo 12).
