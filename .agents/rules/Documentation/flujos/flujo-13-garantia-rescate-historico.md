# Flujo 13 — Garantía con aprobación, rescate en ruta y servicios pasados (página 13)

## Flujo A — Trabajo interno en un equipo en garantía
1. El sistema **avisa** que el equipo está en garantía de fábrica.
2. El mecánico envía a la agencia (flujo 2, rama A) o **pide aprobación** con motivo. → `warranty_approvals`.
3. El aprobador o administrador decide, caso por caso.
4. Aprobada, permite **una** orden interna, que la consume.

## Flujo B — Rescate en ruta
1. Al crear la orden el mecánico la marca como rescate (`service_orders.site` = `ROAD`).
2. Se captura el GPS al **abrir** y al **cerrar**.
3. Son obligatorias la foto de **antes** (se exige en el teléfono para finalizar) y la de **después** (para cerrar).
4. Fuera del taller no hay geocerca ni alerta de área.
5. Después de iniciar (y antes de finalizar), el mecánico puede tocar **"Llegué donde el vehículo"** (`arrive_service`) para registrar la ubicación (`ARRIVE`).
6. Con el trabajo terminado, y solo si el equipo es **externo**, quien gestiona órdenes fija el **valor del servicio** (`service_orders.rescue_amount`, 0 por defecto). Suma al mantenimiento de equipos externos en Finanzas cuando la orden está cerrada. En equipos internos no se pide ni se suma.

## Flujo C — Registro de un servicio pasado
1. La oficina (permiso `register-past-services`) indica equipo, taller, mecánico, fecha anterior a hoy, lectura, trabajos, minutos y "materiales y otros costos".
2. La orden nace `CLOSED` con `is_retroactive`. Sin checklist, fotos, firma ni geocerca.
3. **No descuenta inventario** ni crea alertas de piezas.
4. La lectura entra solo si es coherente con las vecinas, y mueve el medidor solo si es la más reciente y no lo reduce.
5. Cumple los planes preventivos sin disparar avisos ya vencidos y recalcula los indicadores de ese mes sin alertas.

## Código
`ServiceActions`, `WarrantyApprovalController`, `RegisterPastService`. Pantallas `/warranty-approvals` y `/service-orders/past/create`.

## Carga masiva desde Excel
En **Administración → Carga inicial** (solo administrador) se suben el archivo de reparaciones y el de programa de mantenimiento (`ImportHistory`). Los archivos no se guardan. Se puede repetir sin duplicar, no mueve inventario ni envía avisos. Los repuestos usados van a `historical_part_usages` y cuentan en la rotación. Los supuestos están en el comentario de la clase. De la hoja `Validaciones` (lista maestra por empresa y tipo) entran los equipos sin movimientos. El número de chasis y el motor salen de `REPARACION PTYSS`. Todos entran como operativos: la columna "Estado de la unidad" del programa describe la unidad durante la actividad, no su estado actual. Al volver a subir los archivos entra lo nuevo y se completan el chasis y el motor que estén vacíos; lo demás no se actualiza.
