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