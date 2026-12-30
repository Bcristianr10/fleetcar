# Flujo 5 — Servicio con control de campo (página 5)

> Versión ampliada del flujo 2 (rama sin garantía). **Es la que se implementa.** Todo el trabajo del mecánico ocurre en la **PWA** y debe poder hacerse sin conexión (ver flujo 7).

## Objetivo
Ejecutar un servicio con control de ubicación, checklist, evidencias, firmas, tiempos estimado vs real, salida de material y cierre.

## Actores (carriles)
Mecánico (PWA) · Conductor o representante (firma en pantalla, sin login) · Sistema.

## Pasos
1. **Llega el camión.** El mecánico **escanea el QR** del camión o lo busca por placa. → `scan_codes` (`type` = `VEHICLE`).
2. **Registra el kilometraje** y la **foto del odómetro**. Se valida con el flujo 9. → `odometer_readings`.
3. **¿En garantía de fábrica?** Si sí → flujo de garantía (flujo 2, rama A). Si no, continúa.
4. **Crea la orden de servicio**: empresa, taller y mano de obra (trabajos y tarifa). → `service_requests`, `service_orders`, `service_order_labors`.
   - El sistema calcula el **tiempo estimado** = suma de `job_types.estimated_duration_minutes` → `service_orders.estimated_minutes`.
5. **Checklist de entrada** (permite marcar todo correcto). → `service_order_checklists`, `service_order_checklist_answers`.
6. Al recibir el equipo **no** se piden fotos ni firma. En un **rescate en ruta** se exigen foto de antes y de después, y se captura la ubicación al abrir y al cerrar (flujo 13).
7. **Inicia el servicio.** Se **valida la ubicación** (flujo 6). Estado `IN_PROGRESS`; se guarda `started_at`. → `service_order_location_events` (START).
8. **Cronómetro y reparación.** Si el trabajo se detiene: **pausar con motivo** y reanudar (cada acción valida ubicación). → `pauses`, `service_order_location_events` (PAUSE / RESUME).
9. Si requiere materiales: **orden de salida**, escaneando lotes o ítems. El sistema **reserva y descuenta por lote** y carga el costo a la OS. → `material_issues`, `material_issue_lines`, `stocks`. Si sobra material: devolución (flujo 8).
10. **Termina la reparación** y detiene el cronómetro. Se **valida la ubicación**. → `service_order_location_events` (FINISH), `service_orders.finished_at`.
11. **Checklist de salida** y **fotos de evidencia del trabajo terminado** (y de la pieza retirada si aplica). → `service_order_checklists`, `service_order_evidences`.
12. **Firma de entrega** (opcional salvo que `signature_required` = 1) y nombre de quien retira. → `service_order_signatures`, `service_orders.delivered_to`.
13. El sistema calcula **tiempo neto vs estimado**, **costo total** y **alertas de piezas** (piezas con vida útil instaladas → `alerts`, `part_alerts`).
14. **Cierra la orden** (`CLOSED`). Se registran bitácora, avisos e indicadores (flujo 10). Fin.

## Reglas
- **Checklist obligatorio:** no se puede iniciar sin checklist de entrada ni cerrar sin el de salida (parámetro `checklist_required`). Los puntos `required` deben tener respuesta.
- **Firma:** una, de entrega (`CHECK_OUT`), **opcional** por defecto (parámetro `signature_required`); se guarda nombre y documento del firmante y la imagen.
- **Costo real** (solo interno) = costo total − mano de obra de tarifa + horas netas × costo por hora del mecánico (`users.hourly_cost`).
- **Evidencias:** mínimo configurable (`min_evidence_photos`), contadas desde que termina el trabajo (`finished_at`; en un rescate cuentan todas, incluida la de antes), con hora del dispositivo y coordenadas si hay.
- **Tiempo neto** = (fin − inicio) − Σ pausas. Se compara con `estimated_minutes` y alimenta indicadores.
- **Costo total** = mano de obra + materiales − devoluciones.
- La ubicación **no bloquea** (flujo 6); solo advierte y registra.
- Todo se puede hacer sin conexión excepto crear OC y consultar stock en tiempo real (flujo 7). El stock se descuenta al sincronizar.
- Gastos de terceros: se registran en `service_order_external_expenses`; el aprobador decide y solo lo `APPROVED` suma al costo total.
- Anular la orden: flujo 8.

## Estados de la OS
`OPEN` → `IN_PROGRESS` ⇄ `PAUSED` → `CLOSED` · `VOIDED` (flujo 8).

## Tablas involucradas
`service_orders`, `service_requests`, `service_order_labors`, `job_types`, `pauses`, `service_order_checklists`, `service_order_checklist_answers`, `checklist_templates`, `checklist_template_items`, `service_order_evidences`, `service_order_signatures`, `service_order_location_events`, `material_issues`, `material_issue_lines`, `batches`, `stocks`, `odometer_readings`, `alerts`, `part_alerts`, `scan_codes`, `activity_logs`.

## Para el agente de implementación
Acciones sugeridas: `CreateServiceOrder`, `RecordChecklist`, `UploadEvidence`, `CaptureSignature`, `StartService`, `PauseService`, `ResumeService`, `FinishService`, `CreateMaterialIssue`, `CloseServiceOrder`. Cada acción acepta el `uuid` de la operación (idempotencia) y la hora del dispositivo. Los archivos (fotos, firmas) se guardan en disco/S3; en la tabla solo va la URL.

## Decisión sobre stock
La salida de material permite stock negativo (ver flujo 7).

## Estado de implementación
Hecho en `/field` y consultable en el detalle de la orden. Checklist exigido para iniciar y cerrar (`checklist_required`). Las fotos (mínimo `min_evidence_photos`, configurable en Administración → Configuración) y la firma (opcional según `signature_required`) se registran al final del trabajo. Imágenes en el disco privado `local`. La foto se previsualiza y se puede descartar antes de guardarla. El detalle de la orden muestra el mapa de las ubicaciones registradas.


## Ampliación — trabajos, mecánicos y aprobación del supervisor
- **Trabajos de la orden** (`service_order_labors`): cada uno tiene estado (`PENDING`, `IN_PROGRESS`, `PAUSED`, `DONE`), `completed_by_id` y sesiones de tiempo por mecánico (`service_order_task_sessions`, con `pause_reason` y `end_kind`). En la app: play, pausa y check por trabajo; se puede **agregar trabajo** con la orden ya iniciada.
- **Varios mecánicos:** `service_order_mechanics` (orden, mecánico, quién asignó y cuándo); el principal sale de `service_requests.mechanic_id`. En la web, la oficina asigna o reasigna desde la ficha de la orden (bajo el encabezado).
- **Quién hizo cada trabajo:** en la app, el botón "Seleccionar mecánico" de cada trabajo abre un modal con los mecánicos activos del **taller**, con buscador y paginado de 5. Al elegirlo se inicia el trabajo a su nombre y, si no estaba en la orden, se suma. `start_task` y `complete_task` aceptan `mechanic_id`; los trabajos terminados muestran "Hecho por".
- **Paquetes de servicio** (`service_packages`): agrupan **tipos de trabajo**. Los **repuestos sugeridos** se amarran al tipo de trabajo (`item_job_type`); la app sugiere los de los trabajos de la orden. Orden de amarre: repuestos → tipos de trabajo → paquetes.
- **Cierre con aprobación:** al terminar, la orden pasa a `PENDING_APPROVAL` (`submitted_at/by`); el supervisor aprueba o devuelve con nota (`service_order_reviews`, `approved_at/by`).
- **Piezas del cliente:** `service_order_customer_parts` registra piezas que trae el cliente.
