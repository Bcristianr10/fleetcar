# Sistema de compras, inventario y mantenimiento de camiones — contexto general

Léase primero. Este paquete describe qué hace el sistema, quién lo usa y cómo se relacionan los archivos. Diseño original: `Procesos_taller.drawio` (no está en el repositorio; puede no reflejar lo agregado después).

## 1. Stack y decisiones
- **Backend:** Laravel 13, PHP 8.5, portal en Blade con Bootstrap 5.3 y jQuery (la administración es parte del portal; `filament/filament` sigue en `composer.json` pero no hay panel). Base de datos: SQLite en la configuración actual; el esquema se diseñó para MariaDB 10.11 (motor de producción por definir).
- **Cliente del mecánico:** **PWA** instalable en celular o tablet, con trabajo sin conexión (ver `flujos/flujo-07-trabajo-sin-conexion.md`).
- **Idioma:** código, tablas, columnas y valores de enums en inglés. Los textos de la aplicación se escriben en inglés y se traducen al español (`lang/es.json`). Esta documentación está en español.
- **Esquema de datos:** `01-base-de-datos-laravel.md` (tablas, modelos, relaciones, índices, enums). Usuarios y roles usan `users` y `spatie/laravel-permission`.

## 2. Roles
| Rol | Qué hace | Inicia sesión |
|---|---|---|
| Administrador del sistema | usuarios, roles, permisos, plantillas de notificación, parámetros, bitácora | sí |
| Usuario administrativo | catálogos, órdenes de compra, recepción, inventario, transferencias, ubicación de talleres, indicadores, préstamos, planes preventivos, servicios pasados, reporte de Finanzas | sí |
| Aprobador | aprueba o rechaza órdenes de compra (incluidas las de emergencia), anulaciones, órdenes de servicio terminadas y trabajos internos sobre equipos en garantía; recibe las alertas de préstamos | sí |
| Mecánico | abre la solicitud, crea la orden de servicio, ejecuta todo el servicio desde la PWA y pide compras de emergencia | sí |
| Conductor o representante | firma la entrega del equipo en la pantalla del mecánico (firma opcional) | **no** |
| Agencia externa | atiende los camiones en garantía | **no** |
| Sistema | procesos automáticos: estados, stock, costos, alertas, notificaciones, indicadores | — |

## 3. Mapa de flujos
| Archivo | Página del drawio | Qué cubre |
|---|---|---|
| `flujos/flujo-01-compras-e-inventario.md` | 1 | orden de compra, aprobación, recepción, stock, transferencias |
| `flujos/flujo-02-mantenimiento.md` | 2 | servicio de mantenimiento (versión base) y garantía |
| `flujos/flujo-05-servicio-con-control-de-campo.md` | 5 | **versión ampliada** del servicio: ubicación, checklist, fotos, firmas, tiempos |
| `flujos/flujo-06-validacion-de-ubicacion.md` | 6 | geocerca del taller |
| `flujos/flujo-07-trabajo-sin-conexion.md` | 7 | PWA offline y sincronización |
| `flujos/flujo-08-anulacion-y-devolucion.md` | 8 | anular una orden; devolver material |
| `flujos/flujo-09-kilometraje.md` | 9 | reglas de kilometraje |
| `flujos/flujo-10-avisos-bitacora-indicadores.md` | 10 | bitácora, notificaciones, indicadores |
| `flujos/flujo-11-flota.md` | 11 | categorías y medidor, mantenimiento preventivo, préstamos |
| `flujos/flujo-12-credito-emergencia-finanzas.md` | 12 | compras a crédito, compra de emergencia, reporte de Finanzas, rotación |
| `flujos/flujo-13-garantia-rescate-historico.md` | 13 | trabajo interno en garantía, rescate en ruta, servicios pasados |

La página 3 del drawio son los casos de uso (CU-01 a CU-38; CU-16 a CU-28 son los del control de campo y CU-29 a CU-38 los de flota, compras y Finanzas) y la 4 es el ERD.

**Regla de precedencia:** para el servicio de mantenimiento, el flujo 5 reemplaza al 2 en lo que se contradigan. El 2 se conserva porque explica la garantía y el contexto original.

> **Documentos con ampliaciones:** varios flujos (1, 5, 7, 9, 10, 11, 12) y el esquema de datos terminan con secciones "Ampliación" o "Cambios posteriores" que **prevalecen** sobre el texto anterior (FIFO, horómetro, lecturas sin aprobación, préstamos con evidencia, mecánicos por trabajo).

## 4. Glosario
- **OC:** orden de compra. **OS:** orden de servicio.
- **Equipo:** cualquier activo de la flota (`vehicles`), por categoría: mulas, chasis, generadores, equipo pesado o liviano. Se mide en km, horas o sin medidor.
- **Contingencia / Stock:** destino de una pieza que no se compra para un equipo concreto.
- **Rescate:** orden atendida fuera del taller (`site` = `ROAD`).
- **Insumo / Pieza:** insumo se consume (aceite, grasa, filtros); pieza se instala y puede tener vida útil en km o días (alternador, pastillas).
- **Lote / capa:** conjunto recibido con su costo real. Es la capa de costo del inventario **FIFO**; las pantallas trabajan por artículo y el sistema consume las capas más antiguas. Ya no hay vencimiento.
- **Orden de salida:** material que se saca del almacén para una OS.
- **Hoja de vida:** historial completo de un camión (servicios, piezas, costos, tiempos, alertas). Se obtiene consultando OS, salidas, alertas y atenciones externas; no es una tabla propia.
- **Tiempo bruto / neto:** duración total del servicio / sin las pausas.
- **Geocerca:** círculo alrededor del taller (latitud, longitud, radio) dentro del cual se debe iniciar, pausar y finalizar un servicio.
- **Tolerancia:** margen extra sobre el radio que se acepta sin advertencia.

## 5. Reglas transversales (aplican a todos los flujos)
1. Todo cambio relevante (crear, actualizar, anular, aprobar) escribe en `activity_logs`. Ver flujo 10.
2. Todo evento que deba avisar a alguien crea una `notification_messages` por los canales activos del usuario (correo, WhatsApp, push).
3. Las operaciones que mueven stock o costo se ejecutan en una transacción con bloqueo de filas.
4. Las acciones del mecánico pueden llegar tarde (sin conexión). Siempre se guarda `device_date` (cuándo ocurrió) y `server_date` o de sincronización (cuándo llegó). Las reglas se evalúan con la hora real.
5. La ubicación fuera del área **advierte pero no bloquea**; se guarda con comentario opcional.
6. Lo anulado no se borra: cambia de estado y conserva motivo, quién y cuándo.
7. Toda acción que hace esperar (navegar, guardar, buscar, confirmar) bloquea la pantalla con un mensaje (`resources/js/busy.js`, `partials/loader`). Para una tarea nueva: `window.portalLoader.while(mensaje, tarea)`. Un enlace que descarga un archivo lleva `data-no-loader`. Si la página no llega a cambiar, el bloqueo se libera a los 30 s.
8. Escanear (barras o QR) es siempre una alternativa a digitar: ítems, lotes y camiones tienen `scan_codes`.

## 6. Pendientes de negocio
- Definir el motor de base de datos de producción.
- Horas extra (fase 2): existe la tabla `overtime_requests`, sin pantallas.
- Proveedor de WhatsApp.
- Envío de operaciones sin conexión con la app cerrada y copia de respaldos fuera del servidor.
- Detalle por pieza en garantía: hoy hay resumen (`external_services.details`) y adjuntos.
- Ajustar `max_daily_km`, `gps_max_accuracy_m` y `min_evidence_photos` con datos reales.
