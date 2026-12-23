# Flujo 12 — Crédito, compra de emergencia, Finanzas y rotación (página 12)

## Flujo A — Compra de emergencia en calle
1. El mecánico, desde su orden abierta, **solicita** proveedor, artículo (del catálogo), cantidad y costo estimado. → OC `LOCAL`, `is_emergency`, `service_order_id`, destino = el equipo de la orden. Estado `PENDING_APPROVAL`.
2. El **aprobador** aprueba o rechaza.
3. El mecánico **compra y confirma**: cantidad, costo real, número y foto de la factura. → recepción en el taller de la orden.
4. **Saca la pieza** como cualquier material. Fin.

Cada solicitud lleva un artículo. Requiere el permiso `request-emergency-purchases`.

## Flujo B — Reporte mensual de crédito
- Incluye los lotes **recibidos** en el mes (hora de Colombia) de OC a crédito.
- Por lote: proveedor, factura, artículo, cantidad, costo, **destino declarado**, equipos donde realmente se usó (salidas menos devoluciones) y saldo en stock.
- Filtros por mes, proveedor y categoría.

## Flujo B2 — Lo que se debe y lo que ingresa
El reporte de Finanzas tiene cuatro pestañas, todas con el filtro de mes y categoría:
- **Resumen:** por pagar a proveedores (compras a crédito del flujo B), mantenimiento de equipos externos, ingresos por alquiler y **balance** (ingresos menos lo que se debe).
- **Compras a crédito:** el detalle del flujo B, con la cantidad en su propia columna.
- **Equipos externos:** órdenes **cerradas** en el mes de vehículos con `ownership = EXTERNAL`; el monto es el costo real de la orden (o su costo total si no hay mano de obra interna) más el valor del servicio de rescate, si lo tiene y se cobra al dueño del equipo (la empresa del vehículo).
- **Ingresos por préstamos:** alquileres (tipo con `is_rental` y `rental_amount`), contados en el mes de su **fecha de salida**, y **cargos por daños** (`damage_amount`), contados en el mes del **regreso**.
## Flujo C — Rotación
Los artículos se marcan como **alta rotación** (`items.is_high_rotation`). Tres vistas separadas: stock actual, repuestos que más salen en un periodo y equipos con más cambios. Las salidas se cuentan netas de devoluciones.

## Código
`PurchaseOrderActions`, `RegisterGoodsReceipt`, `FinanceReportController`, `InventoryAnalyticsController`. Pantallas `/finance` y `/rotation`.

## Ampliación — compra de emergencia en efectivo
Además del flujo A, `PurchaseOrderActions::registerEmergency` (operación offline `emergency_purchase`) permite registrar una **compra ya hecha en efectivo**: proveedor, artículo, cantidad, costo real y foto de la factura. Crea la OC, la recibe en el taller de la orden y deja el material listo para sacar. Levanta la alerta `EmergencyPurchaseRegistered` para que Compras la revise. Desde la orden en la web, el botón **Devolver a stock** (`service-orders.return-material`) regresa material no usado a su capa FIFO.
