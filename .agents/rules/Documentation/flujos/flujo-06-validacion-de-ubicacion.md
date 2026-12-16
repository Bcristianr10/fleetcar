# Flujo 6 — Validación de ubicación del servicio, geocerca (página 6)

## Objetivo
Registrar dónde se inicia, pausa, reanuda y finaliza un servicio y comprobar si ocurrió dentro del área del taller. **Advierte, no bloquea.**

## Actores
Mecánico (PWA) · Sistema · Responsable que recibe el aviso (usuario administrativo o aprobador, según `alert_types.target_role_id`).

## Datos del taller
`workshops.latitude`, `workshops.longitude`, `workshops.radius_meters`, `workshops.tolerance_meters`, `workshops.requires_location`.

## Pasos
1. **Disparador:** el mecánico inicia, pausa, reanuda o finaliza.
2. La app captura la **ubicación GPS** del equipo (latitud, longitud, precisión en metros).
3. El sistema **calcula la distancia** al taller (Haversine, o `ST_Distance_Sphere` en MariaDB) y la guarda con la precisión.
4. Clasificación:
   - distancia ≤ radio → **INSIDE**
   - radio < distancia ≤ radio + tolerancia → **TOLERANCE** (se acepta sin advertencia)
   - distancia > radio + tolerancia → **OUTSIDE**
5. Si **OUTSIDE**: la app muestra la advertencia «Fuera del área», el mecánico puede dejar un **comentario opcional** y continuar.
6. El sistema **guarda el evento** con su resultado. → `service_order_location_events`.
7. Si fue OUTSIDE, se genera un **aviso** al responsable (alerta + notificación).
8. El sistema **aplica la acción** (iniciar, pausar, reanudar o finalizar). Fin.

## Reglas
- **Nunca se bloquea** la acción por ubicación.
- **Trabajos sin aviso:** cada tipo de trabajo tiene "Avisar si está fuera del taller" (`job_types.alerts_outside_area`). Si la orden incluye uno apagado, el punto se guarda con su resultado, pero no hay advertencia en el teléfono ni alerta.
- **NOT_VALIDATED:** si `requires_location = 0`, el taller no tiene coordenadas, o no hay GPS, se guarda el punto (si existe) con resultado `NOT_VALIDATED`.
- Si `accuracy_meters` supera `gps_max_accuracy_m`, se registra como `NOT_VALIDATED`.
- En modo sin conexión la ubicación se captura en el momento y se valida al sincronizar contra el taller; la hora usada es `device_date`.
- Servicios en carretera: se explican con el comentario.
- Un evento puede ligarse a una `pauses` (`pause_id`).

## Tablas
`service_order_location_events`, `workshops`, `service_orders`, `pauses`, `alerts`, `notification_messages`, `system_settings`.

## Para el agente de implementación
Servicio `GeofenceService::evaluate(Workshop, lat, lng, accuracy): LocationResultEnum`. Cubrirlo con pruebas de borde (exactamente en el radio y en radio+tolerancia). Coordenadas con `decimal(9,6)`.

## Estado de implementación
Ubicación en inicio, pausa, reanudación y fin. Sin GPS o con baja precisión el evento queda `NOT_VALIDATED`; fuera del área advierte y crea una alerta. Nunca bloquea. La ubicación y el radio del taller se eligen en un mapa (Leaflet con OpenStreetMap y búsqueda de direcciones). El detalle de la orden muestra los eventos en el mapa.

## Rescate en ruta (2026-12-11)
Las órdenes con `site` = `ROAD` registran además las acciones `OPEN` y `CLOSE`. No se comparan con la geocerca: quedan `NOT_VALIDATED` y no generan alerta. Las coordenadas se ven junto a las fotos, en el mapa y en el informe PDF.
