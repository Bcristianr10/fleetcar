# Flujo 9 — Reglas de kilometraje (página 9)

## Objetivo
Evitar lecturas de km erróneas o manipuladas, que alimentan garantías, alertas y indicadores.

## Actores
Mecánico (PWA) · Sistema · Aprobador.

> Ver al final "Ampliación — lecturas sin aprobación y horómetro": reemplaza el paso del aprobador y los estados `SUSPICIOUS`/`REJECTED`.

## Pasos
1. **Disparador:** se registra un km (solicitud de servicio, checklist o ajuste).
2. El mecánico ingresa el **km** y la **foto del odómetro**. → `odometer_readings`.
3. **Regla 1:** ¿km ≥ último km registrado del vehículo? Si no → requiere justificación.
4. **Regla 2:** ¿el aumento es razonable para los días transcurridos? (km nuevo − último) ≤ `max_daily_km` × días. Si no → requiere justificación.
5. Si hay justificación (ej. cambio de odómetro): el mecánico la escribe y el **aprobador** decide si autoriza.
   - **Autoriza** → lectura aceptada.
   - **No** → lectura `REJECTED`; se avisa al mecánico. Fin.
6. Si pasó las reglas: se **guarda la lectura** y se **actualiza `vehicles.current_km`**. Fin.

## Estados de la lectura
`VALID` (pasó las reglas o fue autorizada) · `SUSPICIOUS` (pendiente de autorización) · `REJECTED`.

## Reglas
- Una lectura menor al último km solo se acepta como **cambio de odómetro** con justificación, foto y autorización.
- `current_km` solo se actualiza con lecturas `VALID`.
- `max_daily_km` es un parámetro del sistema (`system_settings`); puede ser por vehículo en el futuro.
- `vehicles.average_daily_km` se recalcula con las lecturas válidas y alimenta las alertas por kilometraje.
- Las lecturas offline se validan al sincronizar con la fecha real del dispositivo.

## Tablas
`odometer_readings`, `vehicles`, `service_requests`, `system_settings`, `notification_messages`, `activity_logs`.

## Para el agente de implementación
Servicio `OdometerService::validate(Vehicle, km, deviceDate): OdometerReadingStatusEnum`. Pruebas: km igual, menor, salto grande, vehículo sin lecturas previas.

## Estado de implementación
Reglas en `app/Actions/OdometerActions.php`. La foto del odómetro se pide al registrar km y al crear un servicio. Una lectura inusual no frena el servicio: queda `SUSPICIOUS` y el aprobador decide en `/odometer-readings`; mientras tanto `current_km` no cambia. Si se rechaza, el servicio y sus alertas de piezas vuelven al km vigente. `current_km` solo se digita al crear el vehículo. `average_daily_km` se calcula con las lecturas válidas del último año y reprograma las alertas de piezas por km. El mecánico recibe el aviso de la decisión y, tras un cambio de odómetro aprobado, las alertas conservan la vida útil restante.

## Medidor por equipo (2026-12-11)
- `vehicles.meter_type`: `KM`, `HOURS` o `NONE`. Generadores y equipo pesado usan horas; los chasis no tienen medidor y su control es por fecha.
- En horómetros el máximo es 24 horas por día. Sin medidor no se pide lectura.
- La vida útil en km de una pieza solo aplica a equipos en `KM`.
- Un servicio pasado no hace retroceder el medidor (flujo 13).


## Ampliación — lecturas sin aprobación y horómetro
**Reemplaza** lo dicho arriba sobre `SUSPICIOUS`, `REJECTED` y la decisión del aprobador.
- Ya **no hay aprobación**. Estados de la lectura: `VALID` y `WARNING`. Una lectura inusual (salto mayor a `max_daily_km` o a 24 h/día) se guarda y actualiza el medidor, pero levanta la alerta `OdometerWarning`. Se eliminaron la pantalla de aprobación, su controlador y el permiso `approve-odometer-readings`; las alertas `ODOMETER_PENDING` y `ODOMETER_RESOLVED` ya no existen.
- Una lectura **menor** a la actual solo se aplica con **justificación** (cambio de odómetro).
- `odometer_readings` tiene `km` y `hours` (uno de los dos según el medidor del equipo). `vehicles.current_hours` y `average_daily_hours` acompañan a `current_km` y `average_daily_km`.
- **Lectura rápida** en la app del mecánico: elige la placa y digita km y, en cabezales, también horas. La foto es opcional.
- Prioridad del medidor: un cabezal lleva **horas, km y días** y vence con lo que llegue primero; el resto de categorías usa días, y solo usa el medidor si el plan no tiene días.
