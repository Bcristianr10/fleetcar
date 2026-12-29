# Base de datos para Laravel 13 (MariaDB 10.11)

> Origen: `Procesos_taller.drawio`, página 4 (ERD, nombres en español). Los nombres de este archivo y del código están en inglés. Implementado: migraciones, modelos, enums, factories y seeders (47 tablas nuevas; `users` y roles ya existían).

## 1. Convenciones para el agente que implemente

- **Motor:** diseñado para MariaDB 10.11 (InnoDB, `utf8mb4`); la configuración actual (`.env.example`) y `backup:run` usan **SQLite**. Falta definir el motor de producción. Migraciones con el Schema Builder de Laravel.
- **Nombres:** en inglés, snake_case; tablas en plural y pivotes según la convención de Laravel. Se usan las tablas `users` y `roles` ya existentes. Cada modelo declara `protected $table`.
- **Autenticación:** se mantiene el modelo `App\Models\User` (tabla `users`). Los roles los maneja `spatie/laravel-permission`; no se crean tablas de roles propias.
- **Llaves:** `id` es `BIGINT UNSIGNED` autoincremental (`$table->id()`). Las FK usan `foreignId(...)->constrained('tabla')`. Las tablas pivote y `stocks` usan llave primaria compuesta (`$table->primary([...])`) y sus modelos llevan `public $incrementing = false;`. Toda FK declara `cascadeOnUpdate()` y `restrictOnDelete()` (cascada solo en respuestas de checklist y archivos de garantía).
- **Marcas de tiempo:** las tablas ya traen sus propias fechas de negocio. Todos los modelos usan `public $timestamps = false;`, salvo que el equipo decida lo contrario.
- **Dinero y cantidades:** `decimal(14,2)` para dinero y `decimal(12,3)` para cantidades. En PHP castear a `decimal:2` / `decimal:3` (string) y operar con `bcmath`; nunca con `float`.
- **Enums:** cada columna ENUM se implementa como *backed enum* de PHP (`App\Enums\...`) con cast en el modelo. Los valores están en la sección 4.
- **Zona horaria:** guardar en UTC; mostrar en `America/Bogota`. Las acciones hechas sin conexión conservan la hora del dispositivo (`device_date`).
- **Borrado:** no se borra nada de negocio (órdenes, movimientos, bitácora). Se anula o se desactiva (`active`). Las FK usan `restrict` (por defecto), no `cascade`, salvo en detalles puros (checklist respuestas, archivos).
- **Stock y costos:** toda operación que mueva stock o costo (recepción, transferencia, salida, devolución) se hace dentro de `DB::transaction()` bloqueando filas con `lockForUpdate()`.
- **Cambios respecto a los nombres del ERD:** los nombres se tradujeron del español al inglés; `service_orders.status` incluye también `VOIDED` y `alerts.status` incluye `TRIGGERED`. Los valores de enums nuevos son propuestos y se pueden ajustar.

## 2. Orden de migraciones

Crear en este orden (respeta las dependencias de FK):

1. `users`
2. `roles`
3. `model_has_roles`
4. `companies`
5. `workshops`
6. `company_workshop`
7. `suppliers`
8. `items`
9. `item_supplier`
10. `purchase_orders`
11. `purchase_order_lines`
12. `goods_receipts`
13. `batches`
14. `stocks`
15. `stock_transfers`
16. `stock_transfer_lines`
17. `vehicles`
18. `service_requests`
19. `external_services`
20. `service_orders`
21. `pauses`
22. `job_types`
23. `service_order_labors`
24. `material_issues`
25. `material_issue_lines`
26. `alert_types`
27. `alerts`
28. `part_alerts`
29. `checklist_templates`
30. `checklist_template_items`
31. `service_order_checklists`
32. `service_order_evidences`
33. `service_order_signatures`
34. `service_order_location_events`
35. `material_returns`
36. `material_return_lines`
37. `odometer_readings`
38. `scan_codes`
39. `offline_operations`
40. `system_settings`
41. `activity_logs`
42. `user_channels`
43. `notification_templates`
44. `notification_messages`
45. `indicators`
46. `indicator_values`
47. `external_service_files`
48. `service_order_voids`
49. `service_order_checklist_answers`
50. `service_order_external_expenses`

Agregadas después: `user_workshop`, `passkeys`, `push_subscriptions`, `audit_logs`, las de `spatie/laravel-permission` (`permissions`, `model_has_permissions`, `role_has_permissions`), `maintenance_plans`, `asset_loans`, `asset_loan_notes`, `loan_types`, `engine_types`, `warranty_approvals`, `overtime_requests` y `historical_part_usages`. Cambios posteriores: coordenadas opcionales en `service_order_location_events` y `rejection_reason` en `service_order_voids` y `odometer_readings`.

## 3. Detalle de tablas, modelos, relaciones e índices

### `users` — modelo `User`

Tablas ya existentes en el proyecto (Laravel y `spatie/laravel-permission`): no se migran de nuevo. Las columnas descritas abajo para esta sección no aplican.

Personas que inician sesión (administrador, usuario administrativo, aprobador, mecánico).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(120) | no |  |
| `email` | VARCHAR(150) | no |  |
| `password` | VARCHAR(255) | no |  |
| `active` | BOOLEAN | no |  |
| `hourly_cost` | DECIMAL(14,2) | sí | costo interno por hora del mecánico |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->string('name', 120);
$table->string('email', 150);
$table->string('password', 255);
$table->boolean('active')->default(true);
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(email)`

**Relaciones Eloquent:**

- `createdPurchaseOrders()` → `hasMany(PurchaseOrder::class, 'created_by')`
- `approvedPurchaseOrders()` → `hasMany(PurchaseOrder::class, 'approved_by')`
- `goodsReceipts()` → `hasMany(GoodsReceipt::class, 'received_by')`
- `stockTransfers()` → `hasMany(StockTransfer::class, 'user_id')`
- `serviceRequests()` → `hasMany(ServiceRequest::class, 'mechanic_id')`
- `alerts()` → `hasMany(Alert::class, 'handled_by')`
- `serviceOrderChecklists()` → `hasMany(ServiceOrderChecklist::class, 'completed_by_id')`
- `locationEvents()` → `hasMany(ServiceOrderLocationEvent::class, 'user_id')`
- `materialReturns()` → `hasMany(MaterialReturn::class, 'user_id')`
- `odometerReadings()` → `hasMany(OdometerReading::class, 'user_id')`
- `offlineOperations()` → `hasMany(OfflineOperation::class, 'user_id')`
- `activityLogs()` → `hasMany(ActivityLog::class, 'user_id')`
- `channels()` → `hasMany(UserChannel::class, 'user_id')`
- `notificationMessages()` → `hasMany(NotificationMessage::class, 'user_id')`
- `requestedVoids()` → `hasMany(ServiceOrderVoid::class, 'requested_by_id')`
- `authorizedVoids()` → `hasMany(ServiceOrderVoid::class, 'authorized_by_id')`
- `roles()` → `belongsToMany(Role::class, 'model_has_roles')`

Otras columnas de `users`: `is_internal` (entra con Microsoft 365), `azure_id`, `sso_provider`, `locale` (`en`, `es`), `email_verified_at`, `remember_token`.

### `roles` — modelo `Role`

Tablas ya existentes en el proyecto (Laravel y `spatie/laravel-permission`): no se migran de nuevo. Las columnas descritas abajo para esta sección no aplican.

Roles del sistema.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(60) | no |  |

**Migración (columnas):**
```php
$table->id();
$table->string('name', 60);
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(name)`

**Relaciones Eloquent:**

- `alertaTipos()` → `hasMany(AlertType::class, 'target_role_id')`
- `users()` → `belongsToMany(User::class, 'model_has_roles')`

### `model_has_roles` — modelo `ModelHasRole`

Tablas ya existentes en el proyecto (Laravel y `spatie/laravel-permission`): no se migran de nuevo. Las columnas descritas abajo para esta sección no aplican.

Pivote usuario-rol (un usuario puede tener varios).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | no | PK; FK → `users` |
| `role_id` | BIGINT UNSIGNED | no | PK; FK → `roles` |

**Migración (columnas):**
```php
$table->foreignId('user_id')->constrained('users');
$table->foreignId('role_id')->constrained('roles');
$table->primary(['user_id', 'role_id']);
```

### `companies` — modelo `Company`

Empresa dueña de camiones y de stock.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(150) | no |  |
| `active` | BOOLEAN | no |  |

**Migración (columnas):**
```php
$table->id();
$table->string('name', 150);
$table->boolean('active')->default(true);
```

**Índices adicionales** (las FK ya crean su índice):
- `index(active)`

**Relaciones Eloquent:**

- `purchaseOrders()` → `hasMany(PurchaseOrder::class, 'company_id')`
- `stocks()` → `hasMany(Stock::class, 'company_id')`
- `vehicles()` → `hasMany(Vehicle::class, 'company_id')`
- `serviceOrders()` → `hasMany(ServiceOrder::class, 'company_id')`
- `indicatorValues()` → `hasMany(IndicatorValue::class, 'company_id')`
- `workshops()` → `belongsToMany(Workshop::class, 'company_workshop')`

### `workshops` — modelo `Workshop`

Taller físico. Guarda coordenadas, radio y tolerancia de la geocerca.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(150) | no |  |
| `active` | BOOLEAN | no |  |
| `latitude` | DECIMAL(9,6) | sí |  |
| `longitude` | DECIMAL(9,6) | sí |  |
| `radius_meters` | INT UNSIGNED | no |  |
| `tolerance_meters` | INT UNSIGNED | no |  |
| `requires_location` | BOOLEAN | no |  |

**Migración (columnas):**
```php
$table->id();
$table->string('name', 150);
$table->boolean('active')->default(true);
$table->decimal('latitude', 9, 6)->nullable();
$table->decimal('longitude', 9, 6)->nullable();
$table->unsignedInteger('radius_meters');
$table->unsignedInteger('tolerance_meters');
$table->boolean('requires_location');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(active)`

**Relaciones Eloquent:**

- `purchaseOrders()` → `hasMany(PurchaseOrder::class, 'workshop_id')`
- `stocks()` → `hasMany(Stock::class, 'workshop_id')`
- `outgoingTransfers()` → `hasMany(StockTransfer::class, 'source_workshop_id')`
- `incomingTransfers()` → `hasMany(StockTransfer::class, 'destination_workshop_id')`
- `serviceOrders()` → `hasMany(ServiceOrder::class, 'workshop_id')`
- `indicatorValues()` → `hasMany(IndicatorValue::class, 'workshop_id')`
- `companies()` → `belongsToMany(Company::class, 'company_workshop')`

### `company_workshop` — modelo `CompanyWorkshop`

Pivote: qué talleres atienden a qué empresas.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `company_id` | BIGINT UNSIGNED | no | PK; FK → `companies` |
| `workshop_id` | BIGINT UNSIGNED | no | PK; FK → `workshops` |

**Migración (columnas):**
```php
$table->foreignId('company_id')->constrained('companies');
$table->foreignId('workshop_id')->constrained('workshops');
$table->primary(['company_id', 'workshop_id']);
```

### `suppliers` — modelo `Supplier`

Proveedores de insumos y piezas.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(150) | no |  |
| `active` | BOOLEAN | no |  |
| `payment_terms` | VARCHAR(10) | no | CASH, CREDIT |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->string('name', 150);
$table->boolean('active')->default(true);
```

**Relaciones Eloquent:**

- `purchaseOrders()` → `hasMany(PurchaseOrder::class, 'supplier_id')`
- `items()` → `belongsToMany(Item::class, 'item_supplier')`

### `items` — modelo `Item`

Catálogo de insumos y piezas (con vida útil y avisos para las piezas).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(150) | no |  |
| `type` | ENUM | no | valores: SUPPLY, PART |
| `unit` | VARCHAR(20) | no |  |
| `lifespan_km` | INT UNSIGNED | sí |  |
| `lifespan_days` | INT UNSIGNED | sí |  |
| `warning_km` | INT UNSIGNED | sí |  |
| `warning_days` | INT UNSIGNED | sí |  |
| `is_high_rotation` | BOOLEAN | no | repuesto de alta rotación |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->string('name', 150);
$table->enum('type', ['SUPPLY','PART']);
$table->string('unit', 20);
$table->unsignedInteger('lifespan_km')->nullable();
$table->unsignedInteger('lifespan_days')->nullable();
$table->unsignedInteger('warning_km')->nullable();
$table->unsignedInteger('warning_days')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `index(type)`

**Relaciones Eloquent:**

- `purchaseOrderLines()` → `hasMany(PurchaseOrderLine::class, 'item_id')`
- `suppliers()` → `belongsToMany(Supplier::class, 'item_supplier')`

### `item_supplier` — modelo `ItemSupplier`

Pivote: qué ítems vende cada proveedor.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `supplier_id` | BIGINT UNSIGNED | no | PK; FK → `suppliers` |
| `item_id` | BIGINT UNSIGNED | no | PK; FK → `items` |

**Migración (columnas):**
```php
$table->foreignId('supplier_id')->constrained('suppliers');
$table->foreignId('item_id')->constrained('items');
$table->primary(['supplier_id', 'item_id']);
```

### `purchase_orders` — modelo `PurchaseOrder`

Orden de compra con flujo de aprobación.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `supplier_id` | BIGINT UNSIGNED | no | FK → `suppliers` |
| `company_id` | BIGINT UNSIGNED | no | FK → `companies` |
| `workshop_id` | BIGINT UNSIGNED | no | FK → `workshops` |
| `created_by` | BIGINT UNSIGNED | no | FK → `users` |
| `approved_by` | BIGINT UNSIGNED | sí | FK → `users` |
| `status` | ENUM | no | valores: PENDING_APPROVAL, REJECTED, APPROVED, PARTIAL, CLOSED, CANCELLED |
| `rejection_reason` | VARCHAR(500) | sí |  |
| `date` | DATETIME | no |  |
| `receipt_flow` | VARCHAR(10) | no | BULK, LOCAL |
| `payment_terms` | VARCHAR(10) | no | CASH, CREDIT |
| `is_emergency` | BOOLEAN | no | |
| `service_order_id` | BIGINT UNSIGNED | sí | FK → `service_orders` (compra de emergencia) |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('supplier_id')->constrained('suppliers');
$table->foreignId('company_id')->constrained('companies');
$table->foreignId('workshop_id')->constrained('workshops');
$table->foreignId('created_by')->constrained('users');
$table->foreignId('approved_by')->nullable()->constrained('users');
$table->enum('status', ['PENDING_APPROVAL','REJECTED','APPROVED','PARTIAL','CLOSED','CANCELLED']);
$table->string('rejection_reason', 500)->nullable();
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(status, workshop_id)`
- `index(date)`

**Relaciones Eloquent:**

- `supplier()` → `belongsTo(Supplier::class, 'supplier_id')`
- `company()` → `belongsTo(Company::class, 'company_id')`
- `workshop()` → `belongsTo(Workshop::class, 'workshop_id')`
- `createdBy()` → `belongsTo(User::class, 'created_by')`
- `approvedBy()` → `belongsTo(User::class, 'approved_by')`
- `purchaseOrderLines()` → `hasMany(PurchaseOrderLine::class, 'purchase_order_id')`
- `goodsReceipts()` → `hasMany(GoodsReceipt::class, 'purchase_order_id')`

### `purchase_order_lines` — modelo `PurchaseOrderLine`

Líneas de la orden de compra.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `purchase_order_id` | BIGINT UNSIGNED | no | FK → `purchase_orders` |
| `item_id` | BIGINT UNSIGNED | no | FK → `items` |
| `ordered_quantity` | DECIMAL(12,3) | no |  |
| `estimated_cost` | DECIMAL(14,2) | sí |  |
| `destination` | VARCHAR(10) | sí | VEHICLE, STOCK |
| `vehicle_id` | BIGINT UNSIGNED | sí | FK → `vehicles` |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('purchase_order_id')->constrained('purchase_orders');
$table->foreignId('item_id')->constrained('items');
$table->decimal('ordered_quantity', 12, 3);
$table->decimal('estimated_cost', 14, 2)->nullable();
```

**Relaciones Eloquent:**

- `purchaseOrder()` → `belongsTo(PurchaseOrder::class, 'purchase_order_id')`
- `item()` → `belongsTo(Item::class, 'item_id')`
- `batches()` → `hasMany(Batch::class, 'purchase_order_line_id')`

### `goods_receipts` — modelo `GoodsReceipt`

Llegada de mercancía de una OC aprobada.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `purchase_order_id` | BIGINT UNSIGNED | no | FK → `purchase_orders` |
| `received_by` | BIGINT UNSIGNED | no | FK → `users` |
| `received_at` | DATETIME | no |  |
| `reference` | VARCHAR(100) | sí | factura o contenedor |
| `invoice_date` | DATE | sí | |
| `file_url` | VARCHAR(500) | sí | factura adjunta |
| `disk` | VARCHAR(40) | sí | |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('purchase_order_id')->constrained('purchase_orders');
$table->foreignId('received_by')->constrained('users');
$table->dateTime('received_at');
```

**Relaciones Eloquent:**

- `purchaseOrder()` → `belongsTo(PurchaseOrder::class, 'purchase_order_id')`
- `receivedBy()` → `belongsTo(User::class, 'received_by')`
- `batches()` → `hasMany(Batch::class, 'goods_receipt_id')`

### `batches` — modelo `Batch`

Lote recibido: costo real y fechas. Unidad de trazabilidad del stock.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `goods_receipt_id` | BIGINT UNSIGNED | no | FK → `goods_receipts` |
| `purchase_order_line_id` | BIGINT UNSIGNED | no | FK → `purchase_order_lines` |
| `received_quantity` | DECIMAL(12,3) | no |  |
| `actual_unit_cost` | DECIMAL(14,2) | no |  |
| `manufactured_on` | DATE | sí |  |
| `expires_on` | DATE | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('goods_receipt_id')->constrained('goods_receipts');
$table->foreignId('purchase_order_line_id')->constrained('purchase_order_lines');
$table->decimal('received_quantity', 12, 3);
$table->decimal('actual_unit_cost', 14, 2);
$table->date('manufactured_on')->nullable();
$table->date('expires_on')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `index(expires_on)`

**Relaciones Eloquent:**

- `goodsReceipt()` → `belongsTo(GoodsReceipt::class, 'goods_receipt_id')`
- `purchaseOrderLine()` → `belongsTo(PurchaseOrderLine::class, 'purchase_order_line_id')`
- `stocks()` → `hasMany(Stock::class, 'batch_id')`
- `stockTransferLines()` → `hasMany(StockTransferLine::class, 'batch_id')`
- `materialIssueLines()` → `hasMany(MaterialIssueLine::class, 'batch_id')`

### `stocks` — modelo `Stock`

Existencias por lote, taller y empresa.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `batch_id` | BIGINT UNSIGNED | no | PK; FK → `batches` |
| `workshop_id` | BIGINT UNSIGNED | no | PK; FK → `workshops` |
| `company_id` | BIGINT UNSIGNED | no | PK; FK → `companies` |
| `available_quantity` | DECIMAL(12,3) | no |  |

**Migración (columnas):**
```php
$table->foreignId('batch_id')->constrained('batches');
$table->foreignId('workshop_id')->constrained('workshops');
$table->foreignId('company_id')->constrained('companies');
$table->decimal('available_quantity', 12, 3);
$table->primary(['batch_id', 'workshop_id', 'company_id']);
```

**Índices adicionales** (las FK ya crean su índice):
- `PK compuesta (batch_id, workshop_id, company_id)`
- `index(workshop_id, company_id)`

**Relaciones Eloquent:**

- `batch()` → `belongsTo(Batch::class, 'batch_id')`
- `workshop()` → `belongsTo(Workshop::class, 'workshop_id')`
- `company()` → `belongsTo(Company::class, 'company_id')`

### `stock_transfers` — modelo `StockTransfer`

Movimiento de material entre talleres.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `source_workshop_id` | BIGINT UNSIGNED | no | FK → `workshops` |
| `destination_workshop_id` | BIGINT UNSIGNED | no | FK → `workshops` |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('source_workshop_id')->constrained('workshops');
$table->foreignId('destination_workshop_id')->constrained('workshops');
$table->foreignId('user_id')->constrained('users');
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(date)`

**Relaciones Eloquent:**

- `sourceWorkshop()` → `belongsTo(Workshop::class, 'source_workshop_id')`
- `destinationWorkshop()` → `belongsTo(Workshop::class, 'destination_workshop_id')`
- `user()` → `belongsTo(User::class, 'user_id')`
- `stockTransferLines()` → `hasMany(StockTransferLine::class, 'stock_transfer_id')`

### `stock_transfer_lines` — modelo `StockTransferLine`

Lotes y cantidades transferidos.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `stock_transfer_id` | BIGINT UNSIGNED | no | FK → `stock_transfers` |
| `batch_id` | BIGINT UNSIGNED | no | FK → `batches` |
| `quantity` | DECIMAL(12,3) | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('stock_transfer_id')->constrained('stock_transfers');
$table->foreignId('batch_id')->constrained('batches');
$table->decimal('quantity', 12, 3);
```

**Relaciones Eloquent:**

- `stockTransfer()` → `belongsTo(StockTransfer::class, 'stock_transfer_id')`
- `batch()` → `belongsTo(Batch::class, 'batch_id')`

### `vehicles` — modelo `Vehicle`

Camión: km actual, promedio diario y garantía.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `company_id` | BIGINT UNSIGNED | no | FK → `companies` |
| `plate` | VARCHAR(15) | no |  |
| `current_km` | INT UNSIGNED | no |  |
| `average_daily_km` | DECIMAL(8,2) | sí |  |
| `warranty_until_date` | DATE | sí |  |
| `warranty_until_km` | INT UNSIGNED | sí |  |
| `category` | VARCHAR(20) | sí | TRACTOR, CHASSIS, GENERATOR, HEAVY, LIGHT; con índice |
| `meter_type` | VARCHAR(10) | no | KM, HOURS, NONE |
| `description` | VARCHAR(150) | sí | |
| `operational_status` | VARCHAR(15) | no | OPERATIVE (por defecto), INOPERATIVE; con índice |
| `engine_type_id` | BIGINT UNSIGNED | sí | FK → `engine_types` (restrictOnDelete); solo cabezales |
| `chassis_number` | VARCHAR(20) | sí | número de chasis interno |
| `ownership` | VARCHAR(10) | no | INTERNAL (por defecto), EXTERNAL; con índice |
| `color` | VARCHAR(7) | sí | color de la ilustración del equipo |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('company_id')->constrained('companies');
$table->string('plate', 15);
$table->unsignedInteger('current_km');
$table->decimal('average_daily_km', 8, 2)->nullable();
$table->date('warranty_until_date')->nullable();
$table->unsignedInteger('warranty_until_km')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(plate)`
- `index(company_id, current_km)`

**Relaciones Eloquent:**

- `company()` → `belongsTo(Company::class, 'company_id')`
- `serviceRequests()` → `hasMany(ServiceRequest::class, 'vehicle_id')`
- `partAlerts()` → `hasMany(PartAlert::class, 'vehicle_id')`
- `odometerReadings()` → `hasMany(OdometerReading::class, 'vehicle_id')`
- `indicatorValues()` → `hasMany(IndicatorValue::class, 'vehicle_id')`

### `engine_types` — modelo `EngineType`

Catálogo de motores de los cabezales.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(60) | no | único |
| `active` | BOOLEAN | no | los inactivos no se ofrecen en equipos nuevos |

**Relaciones Eloquent:**

- `vehicles()` → `hasMany(Vehicle::class, 'engine_type_id')`

### `service_requests` — modelo `ServiceRequest`

Inicio de un servicio: vehículo, tipo, km, garantía.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `vehicle_id` | BIGINT UNSIGNED | no | FK → `vehicles` |
| `mechanic_id` | BIGINT UNSIGNED | no | FK → `users` |
| `type` | ENUM | no | valores: PREVENTIVE, CORRECTIVE |
| `mileage` | INT UNSIGNED | no |  |
| `under_warranty` | BOOLEAN | no |  |
| `date` | DATETIME | no |  |
| `is_retroactive` | BOOLEAN | no | registro histórico |
| `recorded_by_id` | BIGINT UNSIGNED | sí | FK → `users` |
| `maintenance_plan_id` | BIGINT UNSIGNED | sí | FK → `maintenance_plans` |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('vehicle_id')->constrained('vehicles');
$table->foreignId('mechanic_id')->constrained('users');
$table->enum('type', ['PREVENTIVE','CORRECTIVE']);
$table->unsignedInteger('mileage');
$table->boolean('under_warranty')->default(false);
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(vehicle_id, date)`

**Relaciones Eloquent:**

- `vehicle()` → `belongsTo(Vehicle::class, 'vehicle_id')`
- `mechanic()` → `belongsTo(User::class, 'mechanic_id')`
- `externalService()` → `hasOne(ExternalService::class, 'service_request_id')`
- `serviceOrder()` → `hasOne(ServiceOrder::class, 'service_request_id')`
- `odometerReadings()` → `hasMany(OdometerReading::class, 'service_request_id')`

### `external_services` — modelo `ExternalService`

Atención de la agencia cuando el camión está en garantía.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_request_id` | BIGINT UNSIGNED | no | FK → `service_requests` |
| `agency` | VARCHAR(150) | no |  |
| `cost` | DECIMAL(14,2) | sí |  |
| `date` | DATE | no |  |
| `details` | TEXT | sí | piezas y trabajos cubiertos |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_request_id')->constrained('service_requests');
$table->string('agency', 150);
$table->decimal('cost', 14, 2)->nullable();
$table->date('date');
$table->text('details')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(service_request_id)`

**Relaciones Eloquent:**

- `serviceRequest()` → `belongsTo(ServiceRequest::class, 'service_request_id')`
- `files()` → `hasMany(ExternalServiceFile::class, 'external_service_id')`

### `service_orders` — modelo `ServiceOrder`

Orden interna de servicio: estado, tiempos, costo total.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_request_id` | BIGINT UNSIGNED | no | FK → `service_requests` |
| `company_id` | BIGINT UNSIGNED | no | FK → `companies` |
| `workshop_id` | BIGINT UNSIGNED | no | FK → `workshops` |
| `status` | ENUM | no | valores: OPEN, IN_PROGRESS, PAUSED, CLOSED, VOIDED |
| `started_at` | DATETIME | sí |  |
| `finished_at` | DATETIME | sí |  |
| `total_cost` | DECIMAL(14,2) | no |  |
| `estimated_minutes` | INT UNSIGNED | sí |  |
| `net_minutes` | INT UNSIGNED | sí |  |
| `diagnosis` | TEXT | sí |  |
| `notes` | TEXT | sí |  |
| `site` | VARCHAR(10) | no | WORKSHOP, ROAD |
| `hourly_cost_applied` | DECIMAL(14,2) | sí | |
| `internal_labor_cost` | DECIMAL(14,2) | sí | |
| `delivered_to` | VARCHAR(150) | sí | quién retira el equipo |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_request_id')->constrained('service_requests');
$table->foreignId('company_id')->constrained('companies');
$table->foreignId('workshop_id')->constrained('workshops');
$table->enum('status', ['OPEN','IN_PROGRESS','PAUSED','CLOSED','VOIDED']);
$table->dateTime('started_at')->nullable();
$table->dateTime('finished_at')->nullable();
$table->decimal('total_cost', 14, 2);
$table->unsignedInteger('estimated_minutes')->nullable();
$table->unsignedInteger('net_minutes')->nullable();
$table->text('diagnosis')->nullable();
$table->text('notes')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(service_request_id)`
- `index(status, workshop_id)`
- `index(company_id, started_at)`

**Relaciones Eloquent:**

- `serviceRequest()` → `belongsTo(ServiceRequest::class, 'service_request_id')`
- `company()` → `belongsTo(Company::class, 'company_id')`
- `workshop()` → `belongsTo(Workshop::class, 'workshop_id')`
- `pauses()` → `hasMany(Pause::class, 'service_order_id')`
- `labors()` → `hasMany(ServiceOrderLabor::class, 'service_order_id')`
- `materialIssues()` → `hasMany(MaterialIssue::class, 'service_order_id')`
- `serviceOrderChecklists()` → `hasMany(ServiceOrderChecklist::class, 'service_order_id')`
- `evidences()` → `hasMany(ServiceOrderEvidence::class, 'service_order_id')`
- `signatures()` → `hasMany(ServiceOrderSignature::class, 'service_order_id')`
- `locationEvents()` → `hasMany(ServiceOrderLocationEvent::class, 'service_order_id')`
- `materialReturns()` → `hasMany(MaterialReturn::class, 'service_order_id')`
- `voids()` → `hasMany(ServiceOrderVoid::class, 'service_order_id')`

### `pauses` — modelo `Pause`

Pausas de una orden con motivo obligatorio.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `reason` | VARCHAR(500) | no |  |
| `started_at` | DATETIME | no |  |
| `finished_at` | DATETIME | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->string('reason', 500);
$table->dateTime('started_at');
$table->dateTime('finished_at')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `index(service_order_id, finished_at)`

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `locationEvents()` → `hasMany(ServiceOrderLocationEvent::class, 'pause_id')`

### `job_types` — modelo `JobType`

Catálogo de trabajos con tarifa fija y duración estimada.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(150) | no |  |
| `flat_rate` | DECIMAL(14,2) | no |  |
| `estimated_duration_minutes` | INT UNSIGNED | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->string('name', 150);
$table->decimal('flat_rate', 14, 2);
$table->unsignedInteger('estimated_duration_minutes')->nullable();
```

**Relaciones Eloquent:**

- `labors()` → `hasMany(ServiceOrderLabor::class, 'job_type_id')`

### `service_order_labors` — modelo `ServiceOrderLabor`

Trabajos realizados en la orden, con la tarifa aplicada.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `job_type_id` | BIGINT UNSIGNED | no | FK → `job_types` |
| `applied_rate` | DECIMAL(14,2) | no |  |
| `note` | VARCHAR(500) | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->foreignId('job_type_id')->constrained('job_types');
$table->decimal('applied_rate', 14, 2);
$table->string('note', 500)->nullable();
```

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `jobType()` → `belongsTo(JobType::class, 'job_type_id')`

### `material_issues` — modelo `MaterialIssue`

Salida de material del almacén para una orden.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->dateTime('date');
```

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `materialIssueLines()` → `hasMany(MaterialIssueLine::class, 'material_issue_id')`

### `material_issue_lines` — modelo `MaterialIssueLine`

Lotes y cantidades sacados, con costo unitario.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `material_issue_id` | BIGINT UNSIGNED | no | FK → `material_issues` |
| `batch_id` | BIGINT UNSIGNED | no | FK → `batches` |
| `quantity` | DECIMAL(12,3) | no |  |
| `unit_cost` | DECIMAL(14,2) | no |  |
| `position` | VARCHAR(60) | sí | posición de la pieza |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('material_issue_id')->constrained('material_issues');
$table->foreignId('batch_id')->constrained('batches');
$table->decimal('quantity', 12, 3);
$table->decimal('unit_cost', 14, 2);
$table->string('position', 60)->nullable();
```

**Relaciones Eloquent:**

- `materialIssue()` → `belongsTo(MaterialIssue::class, 'material_issue_id')`
- `batch()` → `belongsTo(Batch::class, 'batch_id')`
- `partAlert()` → `hasOne(PartAlert::class, 'material_issue_line_id')`
- `materialReturnLines()` → `hasMany(MaterialReturnLine::class, 'material_issue_line_id')`

### `alert_types` — modelo `AlertType`

Tipos de alerta configurables (módulo genérico).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `code` | VARCHAR(40) | no |  |
| `name` | VARCHAR(120) | no |  |
| `target_role_id` | BIGINT UNSIGNED | no | FK → `roles` |
| `lead_days` | INT UNSIGNED | no |  |
| `active` | BOOLEAN | no |  |

**Migración (columnas):**
```php
$table->id();
$table->string('code', 40);
$table->string('name', 120);
$table->foreignId('target_role_id')->constrained('roles');
$table->unsignedInteger('lead_days');
$table->boolean('active')->default(true);
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(code)`

**Relaciones Eloquent:**

- `targetRole()` → `belongsTo(Role::class, 'target_role_id')`
- `alerts()` → `hasMany(Alert::class, 'alert_type_id')`
- `notificationTemplates()` → `hasMany(NotificationTemplate::class, 'alert_type_id')`
- `indicators()` → `hasMany(Indicator::class, 'alert_type_id')`

### `alerts` — modelo `Alert`

Alertas programadas; se leen solo cuando llega fecha_aviso.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `alert_type_id` | BIGINT UNSIGNED | no | FK → `alert_types` |
| `entity` | VARCHAR(40) | no |  |
| `entity_id` | BIGINT UNSIGNED | no |  |
| `message` | VARCHAR(500) | no |  |
| `due_on` | DATE | sí |  |
| `notify_on` | DATE | sí |  |
| `status` | ENUM | no | valores: SCHEDULED, TRIGGERED, HANDLED, CANCELLED |
| `created_on` | DATETIME | no |  |
| `triggered_at` | DATETIME | sí |  |
| `handled_at` | DATETIME | sí |  |
| `handled_by` | BIGINT UNSIGNED | sí | FK → `users` |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('alert_type_id')->constrained('alert_types');
$table->string('entity', 40);
$table->unsignedBigInteger('entity_id');
$table->string('message', 500);
$table->date('due_on')->nullable();
$table->date('notify_on')->nullable();
$table->enum('status', ['SCHEDULED','TRIGGERED','HANDLED','CANCELLED']);
$table->dateTime('created_on');
$table->dateTime('triggered_at')->nullable();
$table->dateTime('handled_at')->nullable();
$table->foreignId('handled_by')->nullable()->constrained('users');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(status, notify_on)  -- consulta del programador`
- `index(entity, entity_id)`

**Relaciones Eloquent:**

- `alertType()` → `belongsTo(AlertType::class, 'alert_type_id')`
- `handledBy()` → `belongsTo(User::class, 'handled_by')`
- `partAlert()` → `hasOne(PartAlert::class, 'alert_id')`
- `notificationMessages()` → `hasMany(NotificationMessage::class, 'alert_id')`

### `part_alerts` — modelo `PartAlert`

Datos extra de alertas de piezas instaladas (km base y objetivo).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `alert_id` | BIGINT UNSIGNED | no | PK; FK → `alerts` |
| `vehicle_id` | BIGINT UNSIGNED | no | FK → `vehicles` |
| `material_issue_line_id` | BIGINT UNSIGNED | no | FK → `material_issue_lines` |
| `installed_on` | DATE | no |  |
| `base_km` | INT UNSIGNED | no |  |
| `target_km` | INT UNSIGNED | sí |  |
| `criterion` | ENUM | sí | valores: MILEAGE, DAYS, BOTH |

**Migración (columnas):**
```php
$table->foreignId('alert_id')->constrained('alerts');
$table->foreignId('vehicle_id')->constrained('vehicles');
$table->foreignId('material_issue_line_id')->constrained('material_issue_lines');
$table->date('installed_on');
$table->unsignedInteger('base_km');
$table->unsignedInteger('target_km')->nullable();
$table->enum('criterion', ['MILEAGE','DAYS','BOTH'])->nullable();
$table->primary('alert_id');  // la PK es a la vez FK (relación uno a uno con alert)
```

**Índices adicionales** (las FK ya crean su índice):
- `PK = alert_id`
- `index(vehicle_id)`

**Relaciones Eloquent:**

- `alert()` → `belongsTo(Alert::class, 'alert_id')`
- `vehicle()` → `belongsTo(Vehicle::class, 'vehicle_id')`
- `materialIssueLine()` → `belongsTo(MaterialIssueLine::class, 'material_issue_line_id')`

### `checklist_templates` — modelo `ChecklistTemplate`

Plantilla de checklist de entrada o salida.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `name` | VARCHAR(120) | no |  |
| `stage` | ENUM | no | valores: CHECK_IN, CHECK_OUT |
| `active` | BOOLEAN | no |  |

**Migración (columnas):**
```php
$table->id();
$table->string('name', 120);
$table->enum('stage', ['CHECK_IN','CHECK_OUT']);
$table->boolean('active')->default(true);
```

**Relaciones Eloquent:**

- `templateItems()` → `hasMany(ChecklistTemplateItem::class, 'template_id')`
- `serviceOrderChecklists()` → `hasMany(ServiceOrderChecklist::class, 'template_id')`

### `checklist_template_items` — modelo `ChecklistTemplateItem`

Puntos de revisión de una plantilla.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `template_id` | BIGINT UNSIGNED | no | FK → `checklist_templates` |
| `description` | VARCHAR(200) | no |  |
| `required` | BOOLEAN | no |  |
| `sort_order` | SMALLINT UNSIGNED | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('template_id')->constrained('checklist_templates');
$table->string('description', 200);
$table->boolean('required');
$table->unsignedSmallInteger('sort_order');
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(template_id, sort_order)`

**Relaciones Eloquent:**

- `template()` → `belongsTo(ChecklistTemplate::class, 'template_id')`
- `answers()` → `hasMany(ServiceOrderChecklistAnswer::class, 'item_id')`

### `service_order_checklists` — modelo `ServiceOrderChecklist`

Checklist diligenciado en una orden.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `template_id` | BIGINT UNSIGNED | no | FK → `checklist_templates` |
| `completed_by_id` | BIGINT UNSIGNED | no | FK → `users` |
| `stage` | ENUM | no | valores: CHECK_IN, CHECK_OUT |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->foreignId('template_id')->constrained('checklist_templates');
$table->foreignId('completed_by_id')->constrained('users');
$table->enum('stage', ['CHECK_IN','CHECK_OUT']);
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(service_order_id, stage)`

**Relaciones Eloquent:**

- `answers()` → `hasMany(ServiceOrderChecklistAnswer::class, 'service_order_checklist_id')`
- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `template()` → `belongsTo(ChecklistTemplate::class, 'template_id')`
- `completedBy()` → `belongsTo(User::class, 'completed_by_id')`

### `service_order_evidences` — modelo `ServiceOrderEvidence`

Fotos de evidencia (antes, después, pieza retirada, odómetro).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `type` | ENUM | no | valores: BEFORE, AFTER, REMOVED_PART, ODOMETER, OTHER |
| `file_url` | VARCHAR(500) | no |  |
| `latitude` | DECIMAL(9,6) | sí |  |
| `longitude` | DECIMAL(9,6) | sí |  |
| `device_date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->enum('type', ['BEFORE','AFTER','REMOVED_PART','ODOMETER','OTHER']);
$table->string('file_url', 500);
$table->decimal('latitude', 9, 6)->nullable();
$table->decimal('longitude', 9, 6)->nullable();
$table->dateTime('device_date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(service_order_id, type)`

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`

### `service_order_signatures` — modelo `ServiceOrderSignature`

Firma digital de recepción o entrega del conductor.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `stage` | ENUM | no | valores: CHECK_IN, CHECK_OUT |
| `signer_name` | VARCHAR(150) | no |  |
| `signer_document` | VARCHAR(30) | no |  |
| `signature_url` | VARCHAR(500) | no |  |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->enum('stage', ['CHECK_IN','CHECK_OUT']);
$table->string('signer_name', 150);
$table->string('signer_document', 30);
$table->string('signature_url', 500);
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(service_order_id, stage)`

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`

### `service_order_location_events` — modelo `ServiceOrderLocationEvent`

Ubicación en cada inicio, pausa, reanudación y fin; resultado de la geocerca.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `pause_id` | BIGINT UNSIGNED | sí | FK → `pauses` |
| `action` | VARCHAR(10) | no | valores: OPEN, START, PAUSE, RESUME, FINISH, CLOSE |
| `latitude` | DECIMAL(9,6) | sí | nulo sin GPS |
| `longitude` | DECIMAL(9,6) | sí | nulo sin GPS |
| `accuracy_meters` | DECIMAL(8,2) | sí |  |
| `distance_meters` | DECIMAL(10,2) | sí |  |
| `result` | ENUM | no | valores: INSIDE, TOLERANCE, OUTSIDE, NOT_VALIDATED |
| `comment` | VARCHAR(500) | sí |  |
| `device_date` | DATETIME | no |  |
| `server_date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->foreignId('user_id')->constrained('users');
$table->foreignId('pause_id')->nullable()->constrained('pauses');
$table->enum('action', ['START','PAUSE','RESUME','FINISH']);
$table->decimal('latitude', 9, 6)->nullable();
$table->decimal('longitude', 9, 6)->nullable();
$table->decimal('accuracy_meters', 8, 2)->nullable();
$table->decimal('distance_meters', 10, 2)->nullable();
$table->enum('result', ['INSIDE','TOLERANCE','OUTSIDE','NOT_VALIDATED']);
$table->string('comment', 500)->nullable();
$table->dateTime('device_date');
$table->dateTime('server_date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(service_order_id, server_date)`
- `index(result)`

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `user()` → `belongsTo(User::class, 'user_id')`
- `pause()` → `belongsTo(Pause::class, 'pause_id')`

### `material_returns` — modelo `MaterialReturn`

Devolución de material no usado a una orden.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `reason` | VARCHAR(500) | no |  |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->foreignId('user_id')->constrained('users');
$table->string('reason', 500);
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(service_order_id)`

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `user()` → `belongsTo(User::class, 'user_id')`
- `materialReturnLines()` → `hasMany(MaterialReturnLine::class, 'material_return_id')`

### `material_return_lines` — modelo `MaterialReturnLine`

Detalle de la devolución con estado (buen estado o dañado).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `material_return_id` | BIGINT UNSIGNED | no | FK → `material_returns` |
| `material_issue_line_id` | BIGINT UNSIGNED | no | FK → `material_issue_lines` |
| `quantity` | DECIMAL(12,3) | no |  |
| `status` | ENUM | no | valores: GOOD, DAMAGED |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('material_return_id')->constrained('material_returns');
$table->foreignId('material_issue_line_id')->constrained('material_issue_lines');
$table->decimal('quantity', 12, 3);
$table->enum('status', ['GOOD','DAMAGED']);
```

**Relaciones Eloquent:**

- `materialReturn()` → `belongsTo(MaterialReturn::class, 'material_return_id')`
- `materialIssueLine()` → `belongsTo(MaterialIssueLine::class, 'material_issue_line_id')`

### `odometer_readings` — modelo `OdometerReading`

Lecturas de kilometraje con foto y validación.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `vehicle_id` | BIGINT UNSIGNED | no | FK → `vehicles` |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `service_request_id` | BIGINT UNSIGNED | sí | FK → `service_requests` |
| `km` | INT UNSIGNED | no |  |
| `photo_url` | VARCHAR(500) | sí |  |
| `status` | ENUM | no | valores: VALID, SUSPICIOUS, REJECTED |
| `justification` | VARCHAR(500) | sí |  |
| `rejection_reason` | VARCHAR(500) | sí | motivo del rechazo |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('vehicle_id')->constrained('vehicles');
$table->foreignId('user_id')->constrained('users');
$table->foreignId('service_request_id')->nullable()->constrained('service_requests');
$table->unsignedInteger('km');
$table->string('photo_url', 500)->nullable();
$table->enum('status', ['VALID','SUSPICIOUS','REJECTED']);
$table->string('justification', 500)->nullable();
$table->string('rejection_reason', 500)->nullable();
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(vehicle_id, date)`
- `index(status)`

**Relaciones Eloquent:**

- `vehicle()` → `belongsTo(Vehicle::class, 'vehicle_id')`
- `user()` → `belongsTo(User::class, 'user_id')`
- `serviceRequest()` → `belongsTo(ServiceRequest::class, 'service_request_id')`

### `scan_codes` — modelo `ScanCode`

Códigos de barras o QR de ítems, lotes y camiones.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `type` | ENUM | no | valores: ITEM, BATCH, VEHICLE |
| `reference_id` | BIGINT UNSIGNED | no |  |
| `code` | VARCHAR(100) | no |  |
| `active` | BOOLEAN | no |  |

**Migración (columnas):**
```php
$table->id();
$table->enum('type', ['ITEM','BATCH','VEHICLE']);
$table->unsignedBigInteger('reference_id');
$table->string('code', 100);
$table->boolean('active')->default(true);
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(type, code)`
- `index(type, reference_id)`

### `offline_operations` — modelo `OfflineOperation`

Operaciones hechas sin conexión y su sincronización.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `uuid` | CHAR(36) | no |  |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `type` | VARCHAR(40) | no |  |
| `payload` | JSON | no |  |
| `device_date` | DATETIME | no |  |
| `synced_at` | DATETIME | sí |  |
| `status` | ENUM | no | valores: PENDING, APPLIED, CONFLICT, REJECTED |
| `details` | VARCHAR(500) | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->uuid('uuid');
$table->foreignId('user_id')->constrained('users');
$table->string('type', 40);
$table->json('payload');
$table->dateTime('device_date');
$table->dateTime('synced_at')->nullable();
$table->enum('status', ['PENDING','APPLIED','CONFLICT','REJECTED']);
$table->string('details', 500)->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(uuid)`
- `index(status, user_id)`

**Relaciones Eloquent:**

- `user()` → `belongsTo(User::class, 'user_id')`

### `system_settings` — modelo `SystemSetting`

Parámetros configurables (clave-valor).

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `key` | VARCHAR(60) | no | PK |
| `value` | VARCHAR(200) | no |  |
| `description` | VARCHAR(300) | no |  |

**Migración (columnas):**
```php
$table->string('key', 60);
$table->string('value', 200);
$table->string('description', 300);
$table->primary('key');
```

**Índices adicionales** (las FK ya crean su índice):
- `PK = key`

### `activity_logs` — modelo `ActivityLog`

Historial inmutable de cambios.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `user_id` | BIGINT UNSIGNED | sí | FK → `users` |
| `entity` | VARCHAR(40) | no |  |
| `entity_id` | BIGINT UNSIGNED | no |  |
| `action` | ENUM | no | valores: CREATE, UPDATE, VOID, APPROVE, REJECT, OTHER |
| `old_value` | JSON | sí |  |
| `new_value` | JSON | sí |  |
| `ip` | VARCHAR(45) | sí |  |
| `device` | VARCHAR(200) | sí |  |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('user_id')->nullable()->constrained('users');
$table->string('entity', 40);
$table->unsignedBigInteger('entity_id');
$table->enum('action', ['CREATE','UPDATE','VOID','APPROVE','REJECT','OTHER']);
$table->json('old_value')->nullable();
$table->json('new_value')->nullable();
$table->string('ip', 45)->nullable();
$table->string('device', 200)->nullable();
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(entity, entity_id)`
- `index(user_id, date)`
- `index(date)`

**Relaciones Eloquent:**

- `user()` → `belongsTo(User::class, 'user_id')`

### `user_channels` — modelo `UserChannel`

Canales de aviso de cada usuario.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `channel` | ENUM | no | valores: EMAIL, WHATSAPP, PUSH |
| `destination` | VARCHAR(150) | no |  |
| `active` | BOOLEAN | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('user_id')->constrained('users');
$table->enum('channel', ['EMAIL','WHATSAPP','PUSH']);
$table->string('destination', 150);
$table->boolean('active')->default(true);
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(user_id, channel, destination)`

**Relaciones Eloquent:**

- `user()` → `belongsTo(User::class, 'user_id')`

### `notification_templates` — modelo `NotificationTemplate`

Texto de cada aviso por canal.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `alert_type_id` | BIGINT UNSIGNED | sí | FK → `alert_types` |
| `channel` | ENUM | no | valores: EMAIL, WHATSAPP, PUSH |
| `subject` | VARCHAR(150) | sí |  |
| `body` | TEXT | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('alert_type_id')->nullable()->constrained('alert_types');
$table->enum('channel', ['EMAIL','WHATSAPP','PUSH']);
$table->string('subject', 150)->nullable();
$table->text('body');
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(alert_type_id, channel)`

**Relaciones Eloquent:**

- `alertType()` → `belongsTo(AlertType::class, 'alert_type_id')`
- `notificationMessages()` → `hasMany(NotificationMessage::class, 'template_id')`

### `notification_messages` — modelo `NotificationMessage`

Avisos enviados y su estado.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` |
| `template_id` | BIGINT UNSIGNED | no | FK → `notification_templates` |
| `alert_id` | BIGINT UNSIGNED | sí | FK → `alerts` |
| `channel` | ENUM | no | valores: EMAIL, WHATSAPP, PUSH |
| `status` | ENUM | no | valores: PENDING, SENT, FAILED, READ |
| `attempts` | TINYINT UNSIGNED | no |  |
| `sent_at` | DATETIME | sí |  |
| `read_at` | DATETIME | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('user_id')->constrained('users');
$table->foreignId('template_id')->constrained('notification_templates');
$table->foreignId('alert_id')->nullable()->constrained('alerts');
$table->enum('channel', ['EMAIL','WHATSAPP','PUSH']);
$table->enum('status', ['PENDING','SENT','FAILED','READ']);
$table->unsignedTinyInteger('attempts')->default(0);
$table->dateTime('sent_at')->nullable();
$table->dateTime('read_at')->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `index(status, channel)`
- `index(user_id, read_at)`

**Relaciones Eloquent:**

- `user()` → `belongsTo(User::class, 'user_id')`
- `template()` → `belongsTo(NotificationTemplate::class, 'template_id')`
- `alert()` → `belongsTo(Alert::class, 'alert_id')`

### `indicators` — modelo `Indicator`

Definición de indicadores y umbrales.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `alert_type_id` | BIGINT UNSIGNED | sí | FK → `alert_types` |
| `code` | VARCHAR(40) | no |  |
| `name` | VARCHAR(120) | no |  |
| `unit` | VARCHAR(20) | no |  |
| `threshold` | DECIMAL(14,2) | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('alert_type_id')->nullable()->constrained('alert_types');
$table->string('code', 40);
$table->string('name', 120);
$table->string('unit', 20);
$table->decimal('threshold', 14, 2)->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(code)`

**Relaciones Eloquent:**

- `alertType()` → `belongsTo(AlertType::class, 'alert_type_id')`
- `indicatorValues()` → `hasMany(IndicatorValue::class, 'indicator_id')`

### `indicator_values` — modelo `IndicatorValue`

Valor calculado de cada indicador por periodo.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `indicator_id` | BIGINT UNSIGNED | no | FK → `indicators` |
| `workshop_id` | BIGINT UNSIGNED | sí | FK → `workshops` |
| `company_id` | BIGINT UNSIGNED | sí | FK → `companies` |
| `vehicle_id` | BIGINT UNSIGNED | sí | FK → `vehicles` |
| `period` | DATE | no |  |
| `value` | DECIMAL(14,2) | no |  |
| `vehicle_category` | VARCHAR(20) | sí | nulo = valor general |

Las columnas añadidas el 2026-12-11 no figuran en el bloque de migración de abajo (ver `database/migrations/2026_12_11_*`).

**Migración (columnas):**
```php
$table->id();
$table->foreignId('indicator_id')->constrained('indicators');
$table->foreignId('workshop_id')->nullable()->constrained('workshops');
$table->foreignId('company_id')->nullable()->constrained('companies');
$table->foreignId('vehicle_id')->nullable()->constrained('vehicles');
$table->date('period');
$table->decimal('value', 14, 2);
```

**Índices adicionales** (las FK ya crean su índice):
- `index(indicator_id, period)`
- `unique(indicator_id, period, workshop_id, company_id, vehicle_id)  -- MariaDB no considera iguales los NULL: validar también en código`

**Relaciones Eloquent:**

- `indicator()` → `belongsTo(Indicator::class, 'indicator_id')`
- `workshop()` → `belongsTo(Workshop::class, 'workshop_id')`
- `company()` → `belongsTo(Company::class, 'company_id')`
- `vehicle()` → `belongsTo(Vehicle::class, 'vehicle_id')`

### `external_service_files` — modelo `ExternalServiceFile`

Archivos adjuntos (varios) de una atención externa.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `external_service_id` | BIGINT UNSIGNED | no | FK → `external_services` |
| `name` | VARCHAR(150) | no |  |
| `file_url` | VARCHAR(500) | no |  |
| `date` | DATETIME | no |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('external_service_id')->constrained('external_services');
$table->string('name', 150);
$table->string('file_url', 500);
$table->dateTime('date');
```

**Índices adicionales** (las FK ya crean su índice):
- `index(external_service_id)`

**Relaciones Eloquent:**

- `externalService()` → `belongsTo(ExternalService::class, 'external_service_id')`

### `service_order_voids` — modelo `ServiceOrderVoid`

Solicitud y resolución de anulación de una orden.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `requested_by_id` | BIGINT UNSIGNED | no | FK → `users` |
| `authorized_by_id` | BIGINT UNSIGNED | sí | FK → `users` |
| `reason` | VARCHAR(500) | no |  |
| `status` | ENUM | no | valores: REQUESTED, AUTHORIZED, REJECTED |
| `requested_at` | DATETIME | no |  |
| `resolved_at` | DATETIME | sí |  |
| `rejection_reason` | VARCHAR(500) | sí | motivo del rechazo |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_id')->constrained('service_orders');
$table->foreignId('requested_by_id')->constrained('users');
$table->foreignId('authorized_by_id')->nullable()->constrained('users');
$table->string('reason', 500);
$table->enum('status', ['REQUESTED','AUTHORIZED','REJECTED']);
$table->dateTime('requested_at');
$table->dateTime('resolved_at')->nullable();
$table->string('rejection_reason', 500)->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `index(service_order_id, status)`

**Relaciones Eloquent:**

- `serviceOrder()` → `belongsTo(ServiceOrder::class, 'service_order_id')`
- `requestedBy()` → `belongsTo(User::class, 'requested_by_id')`
- `authorizedBy()` → `belongsTo(User::class, 'authorized_by_id')`

### `service_order_checklist_answers` — modelo `ServiceOrderChecklistAnswer`

Respuesta a cada punto del checklist.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_checklist_id` | BIGINT UNSIGNED | no | FK → `service_order_checklists` |
| `item_id` | BIGINT UNSIGNED | no | FK → `checklist_template_items` |
| `result` | ENUM | no | valores: OK, FAILURE, NOT_APPLICABLE |
| `note` | VARCHAR(500) | sí |  |

**Migración (columnas):**
```php
$table->id();
$table->foreignId('service_order_checklist_id')->constrained('service_order_checklists');
$table->foreignId('item_id')->constrained('checklist_template_items');
$table->enum('result', ['OK','FAILURE','NOT_APPLICABLE']);
$table->string('note', 500)->nullable();
```

**Índices adicionales** (las FK ya crean su índice):
- `unique(service_order_checklist_id, item_id)`

**Relaciones Eloquent:**

- `serviceOrderChecklist()` → `belongsTo(ServiceOrderChecklist::class, 'service_order_checklist_id')`
- `item()` → `belongsTo(ChecklistTemplateItem::class, 'item_id')`

### `service_order_external_expenses` — modelo `ServiceOrderExternalExpense`

Gastos o trabajos de terceros en una orden de servicio, con aprobación.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `service_order_id` | BIGINT UNSIGNED | no | FK → `service_orders` |
| `supplier_id` | BIGINT UNSIGNED | sí | FK → `suppliers` |
| `registered_by_id` | BIGINT UNSIGNED | no | FK → `users` |
| `resolved_by_id` | BIGINT UNSIGNED | sí | FK → `users` |
| `description` | VARCHAR(500) | no |  |
| `amount` | DECIMAL(14,2) | no |  |
| `invoice_number` | VARCHAR(60) | sí |  |
| `file_url` | VARCHAR(500) | sí |  |
| `status` | ENUM | no | valores: PENDING, APPROVED, REJECTED |
| `rejection_reason` | VARCHAR(500) | sí |  |
| `registered_at` | DATETIME | no |  |
| `resolved_at` | DATETIME | sí |  |

**Índices adicionales:** `index(service_order_id, status)`

**Reglas:** registra el mecánico o `office`; aprueba o rechaza `approver`; solo lo `APPROVED` suma a `service_orders.total_cost`.

**Relaciones Eloquent:** `serviceOrder()`, `supplier()`, `registeredBy()`, `resolvedBy()`; inversas `externalExpenses()`, `registeredExpenses()`, `resolvedExpenses()`.

### `push_subscriptions` — modelo `PushSubscription`

Suscripciones de notificaciones push del navegador.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | no | PK |
| `user_id` | BIGINT UNSIGNED | no | FK → `users` (cascada) |
| `endpoint_hash` | CHAR(64) | no | único |
| `endpoint` | TEXT | no |  |
| `public_key` | VARCHAR(255) | no |  |
| `auth_token` | VARCHAR(255) | no |  |

## Tablas agregadas el 2026-12-11

### `maintenance_plans` — modelo `MaintenancePlan`
Plan preventivo por equipo y tipo de trabajo. Único `(vehicle_id, job_type_id)`; índice `(active, next_due_on)`.
Columnas: `id`, `vehicle_id` FK (nulo en plantillas de categoría), `category` (plantilla), `template_id` FK a sí misma (plan heredado), `is_excluded`, `job_type_id` FK, `interval_days`, `interval_meter`, `last_done_on`, `last_done_meter`, `next_due_on`, `active`. Único también `(category, job_type_id)`.
Relaciones: `vehicle()`, `jobType()`, `template()`, `instances()`.

### `asset_loans` — modelo `AssetLoan`
Préstamo de un equipo a un tercero. Índice `(returned_on, expected_return_on)`.
Columnas: `id`, `vehicle_id` FK, `loan_type_id` FK `loan_types` (nulo en los préstamos anteriores; obligatorio al registrar), `registered_by_id` FK `users`, `borrower_name`, `borrower_document`, `borrower_phone`, `out_on`, `expected_return_on`, `returned_on`, `location`, `departure_condition` (GOOD, FAIR, DAMAGED; obligatorio al registrar, nulo en los anteriores), `departure_notes`, `return_condition` (mismos valores; obligatorio al registrar el regreso), `return_notes`, `rental_amount` DECIMAL(14,2) (obligatorio si el tipo es de alquiler, nulo si no), `damage_amount` DECIMAL(14,2) (solo si volvió dañado; se puede fijar después del regreso).
Relaciones: `vehicle()`, `loanType()`, `registeredBy()`, `notes()`.

### `loan_types` — modelo `LoanType`
Catálogo de motivos de préstamo (inicial: préstamo temporal, alquiler, traslado entre empresas, demostración). Columnas: `id`, `name` único, `active`, `is_rental` (los de alquiler piden un monto y suman en Finanzas). Se mantiene en Catálogos → Tipos de préstamo (permiso `manage-loan-types`); uno en uso no se elimina, se desactiva.

### `asset_loan_notes` — modelo `AssetLoanNote`
Columnas: `id`, `asset_loan_id` FK (cascada), `user_id` FK, `note`, `location`, `date`.

### `warranty_approvals` — modelo `WarrantyApproval`
Aprobación de trabajo interno en garantía; se usa una sola vez. Índice `(status, vehicle_id)`.
Columnas: `id`, `vehicle_id` FK, `requested_by_id` FK, `resolved_by_id` FK, `service_request_id` FK (la orden que la consumió), `status`, `reason`, `rejection_reason`, `requested_at`, `resolved_at`.

### `overtime_requests` — modelo `OvertimeRequest`
Fase 2, sin pantallas. Índice `(status, user_id)`.
Columnas: `id`, `service_order_id` FK, `user_id` FK, `approved_by_id` FK, `started_at`, `finished_at`, `reason`, `status`, `resolved_at`.

### `historical_part_usages` — modelo `HistoricalPartUsage`
Repuestos usados antes del sistema; sin lote, no afectan inventario ni Finanzas. `source_ref` único evita duplicar la carga.
Columnas: `id`, `vehicle_id` FK, `item_id` FK, `service_order_id` FK (nulo si no hay orden), `quantity`, `used_on`, `source_ref`.

### `audit_logs` — modelo `AuditLog`
Accesos (inicio de sesión local y con Microsoft, aceptados y rechazados). Columnas: `id`, `user_id` (0 si no se identificó; sin FK), `event`, `module`, `description`, `ip_address`, `user_agent`, fechas. Se escribe con `App\Helpers\Audit::log()`.

### `passkeys` — paquete `laravel/passkeys`
Llaves de acceso (Face ID, huella): `user_id`, `name`, `credential_id`, `credential`, `last_used_at`.

### Permisos — `spatie/laravel-permission`
`permissions` (`name`, `guard_name`), `role_has_permissions` y `model_has_permissions`; `roles` incluye `guard_name` y el pivote de usuarios usa `model_type` y `model_id`. Los permisos están en `App\Enums\PermissionsEnum` y se asignan en Administración → Permisos.

### Enums nuevos
| Enum | Valores |
|---|---|
| `AssetCategoryEnum` | TRACTOR, CHASSIS, GENERATOR, HEAVY, LIGHT |
| `MeterTypeEnum` | KM, HOURS, NONE |
| `PaymentTermsEnum` | CASH, CREDIT |
| `ReceiptFlowEnum` | BULK, LOCAL |
| `PartDestinationEnum` | VEHICLE, STOCK |
| `ServiceSiteEnum` | WORKSHOP, ROAD |
| `ApprovalStatusEnum` | PENDING, APPROVED, REJECTED |
| `LoanConditionEnum` | GOOD, FAIR, DAMAGED |
| `OperationalStatusEnum` | OPERATIVE, INOPERATIVE |
| `OwnershipEnum` | INTERNAL, EXTERNAL |
| `LocaleEnum` | en, es |
| `RolesEnum` | admin, office, approver, mechanic, user |
| `PartPositionEnum` | Front left, Front right, Rear left outer, Rear left inner, Rear right inner, Rear right outer, Front axle, Rear axle, Engine, Transmission, Cabin |
| `PauseReasonEnum` | Waiting for parts, Waiting for authorization, Meal break, End of shift, Urgent job on another vehicle |
| `ReturnConditionEnum` | GOOD, DAMAGED |
| `AlertTypeEnum` | PART_REPLACEMENT, BATCH_EXPIRATION, WARRANTY_EXPIRATION, INDICATOR_THRESHOLD, OUTSIDE_GEOFENCE, PURCHASE_PENDING, PURCHASE_RESOLVED, EXPENSE_PENDING, EXPENSE_RESOLVED, ODOMETER_PENDING, ODOMETER_RESOLVED, VOID_PENDING, VOID_RESOLVED, SYNC_CONFLICT, STOCK_DEPLETED, SYNC_RESOLVED, NOTIFICATION_FAILED, LOAN_DUE_SOON, LOAN_OVERDUE, MAINTENANCE_DUE, WARRANTY_WORK_PENDING, WARRANTY_WORK_RESOLVED, TEST |

Parámetro nuevo en `system_settings`: `signature_required` (0 por defecto).

## 4. Enums (valores)

- `items.type`: SUPPLY, PART
- `purchase_orders.status`: PENDING_APPROVAL, REJECTED, APPROVED, PARTIAL, CLOSED, CANCELLED
- `service_requests.type`: PREVENTIVE, CORRECTIVE
- `service_orders.status`: OPEN, IN_PROGRESS, PAUSED, CLOSED, VOIDED
- `alerts.status`: SCHEDULED, TRIGGERED, HANDLED, CANCELLED
- `part_alerts.criterion`: MILEAGE, DAYS, BOTH
- `checklist_templates.stage`: CHECK_IN, CHECK_OUT
- `service_order_checklists.stage`: CHECK_IN, CHECK_OUT
- `service_order_checklist_answers.result`: OK, FAILURE, NOT_APPLICABLE
- `service_order_evidences.type`: BEFORE, AFTER, REMOVED_PART, ODOMETER, OTHER
- `service_order_signatures.stage`: CHECK_IN, CHECK_OUT
- `service_orders.rescue_amount`: DECIMAL(14,2), 0 por defecto; valor del servicio de rescate en equipos externos
- `service_order_location_events.action`: OPEN, ARRIVE, CLOSE, START, PAUSE, RESUME, FINISH
- `service_order_location_events.result`: INSIDE, TOLERANCE, OUTSIDE, NOT_VALIDATED
- `material_return_lines.status`: GOOD, DAMAGED
- `odometer_readings.status`: VALID, SUSPICIOUS, REJECTED
- `scan_codes.type`: ITEM, BATCH, VEHICLE
- `offline_operations.status`: PENDING, APPLIED, CONFLICT, REJECTED
- `activity_logs.action`: CREATE, UPDATE, VOID, APPROVE, REJECT, OTHER
- `user_channels.channel`: EMAIL, WHATSAPP, PUSH
- `notification_templates.channel`: EMAIL, WHATSAPP, PUSH
- `notification_messages.channel`: EMAIL, WHATSAPP, PUSH
- `notification_messages.status`: PENDING, SENT, FAILED, READ
- `service_order_voids.status`: REQUESTED, AUTHORIZED, REJECTED

- `service_order_external_expenses.status`: PENDING, APPROVED, REJECTED

## 5. Parámetros del sistema (`system_settings`)

| clave | uso | valor inicial |
|---|---|---|
| `max_daily_km` | máximo de km por día aceptado en una lectura (regla de kilometraje) | 1200 |
| `notification_retries` | intentos de envío antes de marcar FALLIDA | 3 |
| `gps_max_accuracy_m` | precisión GPS máxima para considerar válida la ubicación | 50 |
| `checklist_required` | exigir checklist de entrada y salida | 1 |
| `min_evidence_photos` | fotos mínimas al terminar el trabajo | 2 |
| `warranty_warning_km` | km antes del fin de la garantía para avisar | 1000 |
| `expense_approval_amount` | gastos externos desde este monto requieren aprobación (0: todos) | 0 |
| `currency_symbol` | símbolo que acompaña los valores de dinero | $ |
| `signature_required` | exigir la firma de entrega para cerrar | 0 |
| `maintenance_by_usage` | programar mantenimiento también por km u horas (0: solo por días) | 0 |

## 6. Pendientes de definición

- **Gastos o trabajos externos:** resuelto con `service_order_external_expenses` (requieren aprobación desde `expense_approval_amount`).
- **Detalle por pieza en garantía:** resuelto en parte con `external_services.details`.
- **Descripción de lo realizado:** resuelto con `service_orders.diagnosis`, `service_orders.notes`, `service_order_labors.note` y `material_issue_lines.position`.
- `indicator_values` y valores NULL: la restricción única no cubre filas con NULL en MariaDB; validar en la capa de aplicación.


## Cambios posteriores al diseño original
Prevalecen sobre las tablas de arriba.

| Tabla | Cambio |
|---|---|
| `batches` | sin `manufactured_on` ni `expires_on`; `actual_unit_cost` DECIMAL(14,4). Es la capa de costo FIFO |
| `items` | `purchase_unit`, `conversion_factor` DECIMAL(12,3) |
| `purchase_order_lines` | `purchase_unit`, `conversion_factor`; `estimated_cost` DECIMAL(14,4) |
| `material_issue_lines` | `unit_cost` DECIMAL(14,4) |
| `goods_receipts` | se quitan `file_url` y `disk` |
| `goods_receipt_attachments` (nueva) | `goods_receipt_id`, `file_url`, `disk`, `original_name` |
| `vehicles` | `chassis_number` → `vin`; `engine_number`, `model`, `current_hours`, `average_daily_hours`, `last_service_on/km/hours`, `next_service_on` |
| `odometer_readings` | `km` anulable, `hours`, estados `VALID`/`WARNING`; sin `rejection_reason` |
| `maintenance_plans` | `interval_hours`, `last_done_hours`, `warn_hours`, `warn_km`, `warn_days` |
| `asset_loans` | `out_at`, `receiving_company`, `departure_signature_url/disk`, `photos_required` |
| `asset_loan_photos` (nueva) | `asset_loan_id`, `stage`, `file_url`, `disk`, `original_name` |
| `loan_checklist_items` (nueva) | `name` único, `active` |
| `asset_loan_checklist_answers` (nueva) | `asset_loan_id`, `loan_checklist_item_id`, `condition`, `notes`; único por préstamo e ítem |
| `service_order_mechanics` (nueva) | `service_order_id`, `user_id`, `assigned_by_id`, `assigned_at` |
| `service_order_labors` | `status`, `completed_at/by_id`, `added_by_id`, `added_during_progress` |
| `service_order_task_sessions` (nueva) | `service_order_labor_id`, `user_id`, `started_at`, `ended_at`, `pause_reason`, `end_kind` |
| `service_orders` | `submitted_at/by_id`, `approved_at/by_id` |
| `service_order_reviews` (nueva) | `service_order_id`, `user_id`, `decision`, `notes` |
| `service_packages`, `job_type_service_package` (nuevas) | paquetes y sus tipos de trabajo |
| `item_job_type` (nueva) | repuestos sugeridos por tipo de trabajo (reemplaza a `item_service_package`) |
| `job_categories` (nueva) | categoría de los tipos de trabajo |
