# Flujo 2 — Ejecución de servicios de mantenimiento, versión base (página 2)

> **Precedencia:** el flujo 5 (`flujo-05-servicio-con-control-de-campo.md`) amplía este con checklist, evidencias, firmas, ubicación y tiempos. Si hay contradicción, manda el 5. Este archivo conserva el contexto original y la **rama de garantía**, que sigue vigente.

## Objetivo
Atender el mantenimiento preventivo o correctivo de un camión, controlar tiempos, descontar el material usado, calcular costos y dejar alertas de las piezas instaladas.

## Actores
Mecánico · Agencia externa (sin acceso al sistema) · Sistema.

## Pasos
1. **Disparador:** solicitud de servicio.
2. El mecánico selecciona **vehículo, tipo (Preventivo / Correctivo) y kilometraje actual**. → `service_requests`.
3. **¿En garantía de fábrica?** (el sistema la calcula con `warranty_until_date` y `warranty_until_km` del vehículo). Si lo está, el mecánico elige agencia (rama A) o pide trabajar internamente con aprobación (flujo 13).

### Rama A — En garantía (flujo externo)
4. Se **deriva a la agencia externa**: no hay orden interna ni descuento de inventario.
5. La agencia atiende el camión y entrega orden de servicio o factura.
6. Al finalizar, se **registra la atención y se adjuntan los documentos** (PDF o imagen; **pueden ser varios**). → `external_services`, `external_service_files`.
7. Se **actualiza la hoja de vida** del vehículo. Fin: flujo externo.

### Rama B — Sin garantía (flujo interno)
4. Se **crea la orden de servicio**: empresa, taller y mano de obra (tarifa fija por tipo de trabajo). → `service_orders`, `service_order_labors`.
5. **Inicia el cronómetro** y se ejecuta la reparación. Si el trabajo se detiene: **pausa con motivo obligatorio** y luego reanuda. → `pauses`.
6. ¿Requiere materiales? Si sí: **orden de salida** vinculada a la OS (escaneando lotes o ítems). El sistema consulta stock, **descuenta por lote / vencimiento** y carga el costo a la OS. → `material_issues`, `material_issue_lines`.
7. **Termina la reparación y detiene el cronómetro.**
8. El sistema calcula **tiempo bruto y neto** y el **costo total = mano de obra + materiales**.
9. ¿Se instaló una **pieza con vida útil en km**? Si sí, se **programa una alerta preventiva**: km actual + vida útil. → `alerts`, `part_alerts`.
10. Se **cierra formalmente** la orden. Se consolida la **hoja de vida**: repuestos, costos, tiempos, mano de obra y alertas. Fin.

## Estados de la OS
`OPEN` → `IN_PROGRESS` ⇄ `PAUSED` → `CLOSED`. (La anulación agrega `VOIDED`, ver flujo 8.)

## Reglas
- Garantía: se pierde con **lo que venza primero**. Está vigente solo si `hoy ≤ warranty_until_date` y `km ≤ warranty_until_km` (los que estén definidos).
- Una solicitud tiene como máximo **una** atención externa y como máximo **una** orden de servicio (no ambas).
- Costo total = Σ `service_order_labors.applied_rate` + Σ (`material_issue_lines.quantity × unit_cost`) − devoluciones.
- Tiempo bruto = fin − inicio. Tiempo neto = bruto − Σ pausas.
- Descuento de stock por lote: priorizar el que vence primero (FEFO).
- Alerta de pieza: se crea con `notify_on` calculada; el programador solo lee las que ya llegaron a su fecha (ver flujo 10).

## Tablas involucradas
`vehicles`, `service_requests`, `external_services`, `external_service_files`, `service_orders`, `service_order_labors`, `job_types`, `pauses`, `material_issues`, `material_issue_lines`, `batches`, `stocks`, `alerts`, `alert_types`, `part_alerts`.

## Estado de implementación
Hecho (en `/field`, sin conexión): solicitud, garantía, orden con mano de obra, inicio, pausas, reanudación, fin, salida de materiales (permite stock negativo), gastos externos, cierre y alertas de piezas. Los adjuntos de garantía se suben en línea desde `Órdenes`. La garantía se pierde con lo que venza primero (fecha o km) y un km menor al registrado no la devuelve. Los gastos desde `expense_approval_amount` requieren aprobación; los menores se aprueban solos. Al reemplazar una pieza (mismo artículo y posición) se atiende la alerta anterior. La oficina puede reasignar o pedir la anulación de una orden abierta. El mecánico solo ve sus órdenes. Los lotes vencidos se marcan pero se pueden usar. El gasto admite foto de factura, el rechazo exige motivo y se avisa al mecánico. La posición de la pieza y los motivos de pausa se eligen de una lista (`PartPositionEnum`, `PauseReasonEnum`; la pausa admite otro motivo). Hay un informe imprimible de la orden para el cliente. Los vehículos se importan desde CSV.
