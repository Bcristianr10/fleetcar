# Flujo 8 — Anulación de orden de servicio y devolución de material (página 8)

## Objetivo
Anular una orden sin perder trazabilidad y devolver al almacén el material que no se usó.

## Actores
Mecánico (PWA) · Aprobador · Sistema.

## Flujo A — Anulación
1. **Disparador:** se debe anular una orden de servicio.
2. El mecánico **solicita la anulación** con **motivo obligatorio**. → `service_order_voids` (estado `REQUESTED`).
3. El **aprobador** decide:
   - **Rechaza** → `REJECTED`; la orden continúa. Fin.
   - **Autoriza** → `AUTHORIZED`.
4. ¿Hay material sacado del almacén? Si sí → **devolver el material no usado** (flujo B).
5. El sistema pasa la OS a **`VOIDED`** y guarda motivo, quién y cuándo. Bitácora y aviso. Fin.

## Flujo B — Devolución
1. **Disparador:** sobró material o se anula la OS.
2. El mecánico **escanea el código** del lote o ítem devuelto.
3. Indica **cantidad, estado** (`GOOD` o `DAMAGED`) y motivo. → `material_returns`, `material_return_lines`.
4. El sistema **valida** que no exceda lo sacado en la orden de salida (considerando devoluciones previas).
5. ¿Buen estado?
   - **Sí:** se **reingresa al lote de origen** (suma a `stocks` del taller).
   - **No:** se registra como **dañado o merma**; no vuelve al stock.
6. Se **recalcula el costo de la OS** y se registra en bitácora. Fin.

## Reglas
- La anulación **nunca borra**: la orden queda en `VOIDED`.
- Una OS `CLOSED` **no se puede anular**.
- Devolución máxima por línea = `material_issue_lines.quantity` − devoluciones previas.
- El reingreso conserva costo y fechas del lote original.
- Costo total de la OS = mano de obra + materiales − devoluciones en buen estado.
- Si la OS se anula con material sin devolver, el flujo obliga a decidir su destino (devolver o merma).
- Las alertas de piezas ligadas a una OS anulada se cancelan (`alerts.status = CANCELLED`).

## Tablas
`service_order_voids`, `service_orders`, `material_returns`, `material_return_lines`, `material_issue_lines`, `material_issues`, `batches`, `stocks`, `alerts`, `activity_logs`, `notification_messages`.

## Para el agente de implementación
Acciones: `RequestVoid`, `ResolveVoid`, `RegisterMaterialReturn`. La devolución y el reingreso van en una sola transacción con `lockForUpdate()` sobre `stocks`.

## Estado de implementación
Lógica en `app/Actions/VoidActions.php`. El mecánico solicita la anulación y devuelve material desde `/field`; el aprobador decide en `/voids`. Mientras hay una solicitud pendiente la orden no se puede cerrar. Al anular se rechazan los gastos pendientes. Las órdenes cerradas no se anulan (decisión del negocio). La oficina también puede pedir la anulación desde el detalle de la orden. El rechazo exige un motivo.

## Devolución a inventario (2026-12-11)
Toda salida está ligada a una orden, así que la devolución sigue siendo el flujo B. El reporte de Finanzas y las gráficas de rotación descuentan lo devuelto.
