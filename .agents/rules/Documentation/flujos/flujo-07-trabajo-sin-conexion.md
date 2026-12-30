# Flujo 7 — Trabajo sin conexión y sincronización, PWA (página 7)

## Objetivo
Que el mecánico siga trabajando sin señal y que todo se sincronice sin duplicar ni perder datos.

## Actores
Mecánico · PWA (dispositivo) · Servidor · Responsable que resuelve conflictos (usuario administrativo o aprobador).

## Pasos
1. **Disparador:** el mecánico registra una acción (iniciar, pausar, foto, checklist, firma…).
2. **¿Hay conexión?**
   - **Sí:** se envía directo al servidor (paso 6).
   - **No:** la PWA guarda la acción en el equipo (IndexedDB) con **ID único (UUID)**, **hora real** y **GPS**, la marca `PENDING` y muestra el aviso «sin conexión».
3. La PWA espera a que **vuelva la conexión** (evento `online` o *Background Sync*).
4. **Sincroniza** en el **orden en que se capturó**.
5. El servidor **valida** cada operación: UUID no repetido, reglas de km, ubicación con la hora real, stock.
6. ¿Se aplica sin conflicto?
   - **Sí:** se aplica y queda `APPLIED` con la fecha de sincronización.
   - **No:** queda `CONFLICT` o `REJECTED` con detalle y un responsable lo revisa.
7. Se registra en **bitácora**, se **avisa al mecánico** y se actualiza el equipo. Fin.

## Qué funciona sin conexión
Iniciar, pausar, reanudar y finalizar; checklist; fotos; firmas; registro de km; órdenes de salida con lotes ya descargados.
## Qué requiere conexión
Crear órdenes de compra y consultar stock en tiempo real. El stock descontado offline se confirma al sincronizar; si falta, `CONFLICT`.

## Reglas
- **Idempotencia:** `offline_operations.uuid` es único; reenviar la misma operación no la repite.
- **Hora real:** las reglas (ubicación, tiempos, vencimientos) usan `device_date`; `synced_at` solo informa.
- **Orden:** las operaciones de una misma orden se aplican en secuencia; si una falla, las dependientes quedan en espera.
- **Archivos pesados** (fotos): se suben por separado (cola propia) y se enlazan por UUID.
- **Estados:** `PENDING` → `APPLIED` | `CONFLICT` | `REJECTED`.
- Cachear con *service worker*: shell de la app y catálogos (tipos de trabajo, checklist, lotes del taller).

## Tablas
`offline_operations`, `activity_logs`, `notification_messages` y las del flujo al que pertenezca cada operación.

## Para el agente de implementación
Endpoint `POST /field/sync` (con la sesión web) que recibe un lote de operaciones `{uuid, type, payload, device_date}` y devuelve el resultado por operación. Cada `type` se despacha a la misma acción de negocio que usa el modo en línea (no duplicar lógica). Pruebas: reenvío duplicado, orden alterado, conflicto de stock.

## Decisiones confirmadas (2026-12-07)
- El módulo del mecánico (órdenes de servicio) es el **único** que funciona sin conexión.
- Cada mecánico usa su propio teléfono.
- El material solo sale para órdenes de servicio y la salida **permite dejar el stock negativo** (las transferencias siguen validando stock).
- Los conflictos de sincronización los revisa el rol `office`.
- Un mecánico puede rotar por varios talleres (`user_workshop`, se asigna en el formulario del taller).

## Implementación
- Pantalla del mecánico: `/field` (`resources/js/field.js`, datos y cola en IndexedDB, caché `field-v1` en `public/sw.js`).
- `GET /field/data` descarga el snapshot; `POST /field/sync` aplica las operaciones (`SyncOfflineOperation`).
- Cada acción nueva es un caso de `OfflineOperationTypeEnum` y se aplica en `SyncOfflineOperation`.
- Conflictos: `/sync-conflicts` (rol `office`).

## Estado de implementación
Cola en IndexedDB (`resources/js/field.js`). Un error del servidor deja la operación en conflicto sin detener la cola; lo que depende de un conflicto se retiene en el teléfono; las fotos se envían al final. Reintenta al recuperar señal, al volver a la app y cada minuto. Pendiente: envío con la app cerrada (Background Sync, no disponible en iOS).

## Pantalla bloqueada durante cada acción (2026-12-16)
Mientras una acción del mecánico se procesa, la pantalla queda bloqueada y dice qué hace: obtener la ubicación, procesar la foto, guardar y enviar. Si el envío tarda más de 20 s se libera y sigue de fondo (la acción ya quedó en el teléfono). La sincronización automática no bloquea.

## Operaciones (`OfflineOperationTypeEnum`)
`odometer_reading`, `create_service`, `warranty_service`, `request_warranty_work`, `arrive_service`, `start_service`, `pause_service`, `resume_service`, `finish_service`, `close_service`, `issue_material`, `return_material`, `external_expense`, `evidence`, `delete_evidence`, `signature`, `checklist`, `request_void`, `request_purchase`, `receive_purchase`.

## Operaciones nuevas (2026-12-11)
`request_warranty_work`, `request_purchase` y `receive_purchase`. La orden de servicio admite el campo `site` y el cierre `delivered_to`; ambos son opcionales, para no romper operaciones pendientes en un teléfono.


## Operaciones agregadas después
`start_task`, `pause_task`, `complete_task`, `add_task` (trabajos de la orden; los dos primeros aceptan `mechanic_id`), `emergency_purchase` (compra en efectivo) y `assign_mechanics` (asignación directa; la app ya no tiene botón, pero el servidor la acepta para operaciones pendientes). Las fotos se reducen a 1600 px antes de guardarse en el teléfono. La app descarga además `mechanics` (activos de sus talleres) y `me`.
