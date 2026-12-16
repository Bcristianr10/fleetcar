# Flujo 1 — Compras, recepción de mercancía e inventario (página 1)

## Objetivo
Comprar insumos y piezas con aprobación, recibirlos por lote con su costo real, mantener el stock por taller y empresa, y moverlo entre talleres.

## Actores
Usuario administrativo (crea, recibe, transfiere) · Aprobador (aprueba o rechaza) · Sistema (estados, comparación, stock).

## Flujo A — Orden de compra y recepción
1. **Disparador:** hay necesidad de reabastecimiento.
2. El usuario administrativo **crea la OC**: proveedor, empresa, taller, y por cada ítem la cantidad y el costo estimado. → `purchase_orders`, `purchase_order_lines`. Estado `PENDING_APPROVAL`.
3. El **aprobador** decide:
   - **Aprueba** → estado `APPROVED` (queda visible en Recepción). Guarda `approved_by`.
   - **Rechaza** → estado `REJECTED` con `rejection_reason`. El administrativo decide: **ajustar** (vuelve al paso 2) o **cancelar** (`CANCELLED`, fin).
4. **Llega el pedido.** El administrativo abre Recepción e **importa la OC aprobada**. → `goods_receipts`.
5. Registra **por ítem**: cantidad recibida, costo real, tipo (insumo o pieza) y fechas de elaboración y vencimiento. Puede **escanear el código** del ítem. → un `batches` por línea (`batches.purchase_order_line_id`).
6. El sistema **compara recibido contra pedido** (por `purchase_order_lines`).
7. El sistema **suma al stock** del taller y empresa. → `stocks` (por lote, taller y empresa).
8. Decisión **¿recibido 100%?**
   - **No** → OC `PARTIAL` (saldo pendiente). Una nueva entrega vuelve al paso 4.
   - **Sí** → OC `CLOSED`. Fin: material disponible.

## Flujo B — Transferencia entre talleres
1. **Disparador:** un taller necesita material que a otro le sobra.
2. El administrativo genera la **transferencia**: taller origen, taller destino, lotes y cantidades. → `stock_transfers`, `stock_transfer_lines`.
3. El sistema **descuenta el lote en el origen e ingresa en el destino**, conservando costo y fechas del lote. → `stocks` (dos filas).

## Estados de la OC
`PENDING_APPROVAL` → `APPROVED` → `PARTIAL` → `CLOSED` · alternativas: `REJECTED` → (ajustar) `PENDING_APPROVAL` o `CANCELLED`.

## Tablas involucradas
`purchase_orders`, `purchase_order_lines`, `goods_receipts`, `batches`, `stocks`, `stock_transfers`, `stock_transfer_lines`, `suppliers`, `item_supplier`, `items`, `scan_codes`, `companies`, `workshops`, `users`.

## Reglas
- Solo se puede recibir una OC `APPROVED` o `PARTIAL`.
- Se permite recibir más de lo pedido; la orden queda `CLOSED` cuando cada línea alcanza lo pedido.
- El stock nunca queda negativo: la transferencia valida `available_quantity` con bloqueo de fila.
- El lote conserva `actual_unit_cost` y fechas; el costo de las salidas sale del lote.
- Quien crea la OC solo puede aprobarla si tiene el permiso `approve-own-purchase-orders`.

## Notificaciones y bitácora
Aviso al aprobador cuando hay una OC pendiente; aviso al creador cuando se aprueba o rechaza. Bitácora en cada cambio de estado.

## Para el agente de implementación
Acciones sugeridas: `CreatePurchaseOrder`, `ApprovePurchaseOrder`, `RejectPurchaseOrder`, `RegisterGoodsReceipt`, `CreateStockTransfer`. Políticas por rol: Usuario administrativo y Aprobador.

## Estado de implementación
Pantallas en el portal (no en Filament). Lógica en `app/Actions`. Etiquetas QR de artículos y lotes (`/scan`). La recepción admite escanear (lector o cámara). El administrador ajusta existencias en `Inventario` (queda en bitácora); una OC aprobada o parcial se puede cerrar con saldo pendiente; se avisa cuando un lote se agota. Una OC se puede duplicar; al crearla se ofrecen los artículos del proveedor con su último costo. Las etiquetas se pueden imprimir por recepción. Los artículos se importan desde CSV.

## Ampliación 2026-12-11
- La OC define **tipo de recepción** (`BULK`: importación o contenedor a inventario general; `LOCAL`: compra directa), **condición de pago** (por defecto la del proveedor) y si es **de emergencia**.
- Cada línea puede indicar **destino**: un equipo de la empresa o "Contingencia / Stock". En compras a **crédito** es obligatorio, al crear la OC o al recibir (también al recibir escaneando).
- La recepción admite número de factura o contenedor, fecha y archivo de la factura.
- Compra de emergencia y reporte de Finanzas: flujo 12.