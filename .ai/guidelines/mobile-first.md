## Mobile First (regla principal)

Aplica siempre, sin que el usuario lo pida, a toda vista, componente o estilo que crees o modifiques.

- Diseña primero para un ancho de 360px y amplía con los breakpoints `sm`, `md`, `lg` y `xl`.
- En SCSS/CSS usa `min-width` (`@include media-breakpoint-up()`); no uses `max-width` para adaptar escritorio a móvil.
- Frontend público: usa la grilla de Bootstrap 5.3 partiendo de `col-12` (ejemplo: `col-12 col-md-6 col-lg-4`).
- Sin scroll horizontal: nada de anchos fijos en píxeles en contenedores; imágenes con `img-fluid`.
- Tablas: envuélvelas en `table-responsive` o muéstralas como tarjetas en móvil.
- Áreas táctiles de al menos 44x44px; ninguna función puede depender solo de `hover`.
- Formularios: una columna en móvil, con el `type` e `inputmode` adecuados en cada campo.
- Modales y menús deben poder usarse en pantallas pequeñas y permitir scroll vertical.
- Crear y editar se abren en un modal, no en una pantalla nueva (ver skill `corporate-ui`).
- Navegación de la parte pública autenticada: en teléfonos y tablets (también en horizontal) el menú va **fijo abajo**; en escritorio con ratón hay **panel lateral izquierdo y navbar**. Detalle en la skill `corporate-ui`.
- Filament: el layout de 2 columnas aplica desde `lg` (`->columns(['default' => 1, 'lg' => 2])`); en tablas oculta columnas secundarias con `->visibleFrom('md')`.
- Antes de crear o modificar cualquier vista o estilo, activa la skill `corporate-ui` y sigue su estilo.
