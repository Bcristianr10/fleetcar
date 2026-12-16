# Flujo 9 — Reglas de kilometraje (página 9)

## Objetivo
Evitar lecturas de km erróneas o manipuladas, que alimentan garantías, alertas y indicadores.

## Actores
Mecánico (PWA) · Sistema · Aprobador.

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
