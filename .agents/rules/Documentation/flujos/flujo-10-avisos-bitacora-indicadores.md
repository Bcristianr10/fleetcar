# Flujo 10 — Bitácora, notificaciones e indicadores (página 10)

## Objetivo
Dejar historial de todo cambio, avisar a la persona correcta por el canal que use, y calcular indicadores de gestión.

## Actores
Sistema · Servicio de notificaciones · Usuario destinatario.

## Flujo A — Bitácora y notificaciones
1. **Disparador:** alguien crea, cambia o anula un registro.
2. El sistema **guarda en bitácora**: quién, qué entidad, valor anterior y nuevo, fecha, IP y equipo. → `activity_logs` (solo inserción).
3. ¿El evento genera un aviso? Si no: fin.
4. Si sí: busca la **plantilla** y los **canales activos** del destinatario. → `notification_templates`, `user_channels`.
5. Crea la **notificación `PENDING`** y la envía por correo, WhatsApp o push. → `notification_messages`.
6. ¿Se envió? Sí → `SENT`; el usuario la abre → `READ`. No → se **reintenta** según `notification_retries`; si se agotan → `FAILED` y se avisa al administrador.

## Flujo B — Indicadores
1. **Disparador:** cierre del día (tarea programada, `schedule:run`).
2. Calcula indicadores: tiempo estimado vs real, tiempo neto por tipo de trabajo, costo por camión y por km, repuestos con fallas repetidas, pausas por motivo, servicios fuera de área. → `indicators`, `indicator_values` por periodo, taller, empresa y vehículo.
3. ¿Algún indicador supera su **umbral**? Si sí: crea una **alerta** (`alert_types` ligado) y su notificación (vuelve al paso 4 del flujo A).
4. Los usuarios consultan el tablero. Fin.

## Alertas (módulo genérico)
- `alert_types` define código, rol destino, días de anticipación.
- `alerts` se **programa** con `notify_on`; el programador diario solo lee `status = SCHEDULED AND notify_on <= hoy` y las pasa a `TRIGGERED`; al atenderse → `HANDLED`. No se recalcula nada en cada consulta.
- Sirve para piezas (`part_alerts`), vencimientos de lotes, garantías, indicadores y servicios fuera de área.

## Reglas
- La bitácora **no se edita ni se borra**.
- Un usuario sin canal activo recibe el aviso solo en la aplicación.
- Los canales se activan por usuario; WhatsApp requiere proveedor aprobado (definir).
- Los envíos van en **colas** de Laravel (`ShouldQueue`), con reintentos y *backoff*.
- Estados del aviso: `PENDING`, `SENT`, `FAILED`, `READ`.

## Tablas
`activity_logs`, `notification_messages`, `notification_templates`, `user_channels`, `alerts`, `alert_types`, `part_alerts`, `indicators`, `indicator_values`, `system_settings`.

## Para el agente de implementación
Observers o un trait `Auditable` para la bitácora; eventos de dominio → *listener* → `NotificationService`; comando programado `indicators:calculate` y `alerts:trigger`.

## Estado de implementación
Avisos en `app/Actions/Notifier.php`; el canal `PUSH` representa el aviso dentro de la aplicación y el correo se activa en el perfil. `alerts:trigger` e `indicators:calculate` corren a diario (requiere el cron `php artisan schedule:run`). En Administración: parámetros, tipos de alerta, plantillas de correo y bitácora. Notificaciones push del navegador (se activan en el perfil; claves con `php artisan webpush:keys`, envío por la cola). Pendiente: WhatsApp (falta proveedor). Leer un aviso no atiende la alerta. Garantías avisadas por fecha y por km (`warranty_warning_km`). `backup:run` respalda a diario la base y los archivos en `storage/app/backups` (falta copiarlos fuera del servidor). El menú muestra contadores de pendientes. Los indicadores muestran la tendencia de los últimos 6 meses.

## Ampliación 2026-12-11
- Tipos de alerta nuevos: préstamo por vencer, préstamo vencido, mantenimiento por vencer, trabajo en garantía pendiente y resuelto. Salen con el mismo `alerts:trigger` diario.
- `indicator_values.vehicle_category`: además del valor general se guarda uno por categoría. Las alertas por umbral usan solo el general.

## Tablero operativo (2026-12-16)
Para quien consulta indicadores, el tablero muestra "Operación de un vistazo" (`App\Actions\OperationsOverview`): tarjetas con color verde, amarillo o rojo y enlace a la pantalla donde se actúa, y listas de "lo que requiere atención". Cada tarjeta o lista solo sale si el rol tiene el permiso de esa pantalla, y respeta el filtro de categoría.

| Tarjeta | Qué mide | Rojo / amarillo |
|---|---|---|
| Disponibilidad de la flota | equipos operativos y fuera de taller sobre el total | menos de 75 % / menos de 90 % |
| Mantenimiento al día | planes de equipos sin vencer sobre los activos; muestra vencidos y los que vencen en 7 días | verde solo sin vencidos; amarillo desde 90 % |
| Órdenes detenidas | órdenes sin cerrar con 3 o más días | más de 3 / de 1 a 3 |
| Proporción de trabajo preventivo | solicitudes preventivas del mes sobre el total | menos de 40 % / menos de 60 % |
| Garantías por vencer | equipos cuya garantía termina en 30 días | amarillo si hay alguno |
| Préstamos vencidos | préstamos abiertos pasados de su fecha de regreso | rojo si hay alguno |
| Costo de mantenimiento del mes | costo de las órdenes cerradas frente al mes anterior | más de 20 % / hasta 20 % de aumento |

El tablero tiene dos pestañas: **Resumen** (decisiones pendientes, órdenes, estado de la flota y operación de un vistazo) e **Indicadores detallados** (indicadores mensuales, tendencias, pausas y tiempo por trabajo, con el filtro de mes). Cada indicador mensual y cada detalle (pausas, tiempo por tipo de trabajo) muestran solo los 5 primeros; los indicadores por equipo avisan cuántos más hay.

Listas: mantenimiento vencido, órdenes abiertas hace más tiempo, equipos con 3 o más correctivos en 90 días y equipos con mayor costo del mes. Los umbrales son constantes de la clase y se ajustan allí.


## Alertas agregadas
`OdometerWarning` (lectura inusual), `MaintenanceDue` y `MaintenanceOverdue` (preventivo, también a la oficina), `LoanDueToday` y `LoanOverdue` (préstamos, al aprobador y a Compras), `EmergencyPurchaseRegistered`. Eliminadas: `BATCH_EXPIRATION`, `ODOMETER_PENDING`, `ODOMETER_RESOLVED`.
