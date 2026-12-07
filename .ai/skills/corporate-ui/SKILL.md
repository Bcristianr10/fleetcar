---
name: corporate-ui
description: "Estilo visual corporativo del portal. Úsala SIEMPRE antes de crear o modificar cualquier vista Blade, componente, partial, correo o archivo SCSS de la parte pública (login, páginas internas, navbar, tarjetas, tablas, formularios, estados vacíos), aunque el usuario no mencione diseño ni estilos."
---

# UI corporativa

Estética ejecutiva y sobria: azul marino, gris pizarra, fondo blanco humo, Inter y sombras suaves.

## Referencias (léelas antes de crear algo parecido)

- Página interna y estado vacío: `resources/views/requests/index.blade.php`
- Navbar, panel lateral y menú inferior: `resources/views/partials/topbar.blade.php`, `sidebar.blade.php`, `bottombar.blade.php`
- Acceso (pantalla no autenticada): `resources/views/auth/login.blade.php` y `resources/scss/login.scss`

## Reglas de estilo

1. Primero clases y componentes de Bootstrap 5.3. CSS propio solo si Bootstrap no lo resuelve.
2. El CSS propio va en SCSS, nunca en bloques `<style>` ni en atributos `style`. Estilos compartidos en `resources/scss/app.scss`; los de una sola pantalla en su propio `.scss`, registrado en `vite.config.js` y cargado con `@push('css')`.
3. Colores: solo las variables de `resources/scss/_brand.scss` o las utilidades del tema (`text-primary`, `bg-primary-subtle`, `text-body-secondary`). No escribas colores hexadecimales nuevos en vistas.
4. La fuente Inter ya se carga en `layouts.main`. No añadas otras fuentes ni dependencias.
5. Iconos FontAwesome classic: `<i class="fa-solid fa-clock"></i>`.
6. Multiidioma: cumple la sección "Idiomas".
7. Mobile first: diseña desde 360px y cumple la guía `mobile-first`.

## Navegación y estructura (obligatorio)

Aplica a las vistas autenticadas (`layouts.home`), que ya incluyen todo: no dupliques menús.

| Dispositivo | Estructura |
|---|---|
| Teléfono y tablet, vertical u horizontal | Barra superior simple y menú fijo abajo |
| Escritorio o pantallas mayores con ratón | Panel lateral izquierdo y navbar superior |

- El corte no depende solo del ancho: usa el mixin `portal-desktop` (`lg` + `hover: hover` + `pointer: fine`) y las clases `portal-desktop-only` / `portal-mobile-only`. No uses `d-lg-*` para la navegación.
- Opciones y permisos: solo en `App\Enums\PortalSectionEnum`; las usan el panel y el menú inferior.
- **Permisos:** cada opción del menú tiene su propio permiso (`PermissionsEnum` + `PortalSectionEnum::permission()`), la ruta exige el mismo (`can:`) y el seeder lo asigna a los roles. Nunca se muestra una opción por nombre de rol.
- **Agrupación:** las secciones de un mismo flujo van en un grupo (`PortalGroupEnum`). El menú muestra solo el grupo; al tocarlo abre una pantalla con tarjetas de sus opciones, y dentro de cada una hay pestañas para cambiar entre ellas (`partials/group-tabs`). Toda pantalla nueva de un flujo se agrega a su grupo.
- **Panel lateral** (`partials/sidebar`): fondo `bg-surface` con `border-end`, logos y botón para contraer arriba, opciones con icono y texto; la activa va en una pastilla con borde y sombra suave. Contraído muestra solo iconos.
- **Navbar** (`partials/topbar`): plana con `border-bottom`; ruta de navegación a la izquierda; a la derecha iconos de acción y el usuario (avatar, nombre y rol).
- **Menú de usuario:** tarjeta redondeada; cabecera con avatar, nombre y correo; cada opción con icono, título y descripción corta en gris; cerrar sesión al final, separado.
- **Menú inferior** (`partials/bottombar`): máximo 5 posiciones con icono y texto; si hay más, la quinta es "More".
- No agregues botones u opciones sin una función real.

## Estilo de contenido en escritorio

- Encabezado: título `h4 fw-semibold` y una línea descriptiva en `text-body-secondary`.
- Cambios de vista (tabla, tarjetas, calendario): `nav nav-underline` con icono.
- Tableros: columnas `bg-body-tertiary rounded-4` con contador; tarjetas blancas con borde, título, resumen, estado como `badge rounded-pill` con color `-subtle` y metadatos con icono.

## Idiomas (obligatorio)

- Todo texto visible se escribe en inglés dentro de `@lang()` (Blade) o `__()` (PHP), incluidos botones, placeholders, `aria-label`, confirmaciones, mensajes de error y etiquetas de enums.
- Cada clave nueva se agrega en el mismo cambio a `lang/es.json`. Los textos del framework (validación, acceso, paginación) van en `lang/es/*.php`.
- No concatenes frases: usa parámetros (`__('Order #:id', ['id' => $id])`).
- Idiomas disponibles: `App\Enums\LocaleEnum`. El usuario elige el suyo en "My profile" (`users.locale`); sin preferencia se usa el del navegador (middleware `SetLocale`).
- Para sumar un idioma: nuevo caso en `LocaleEnum`, `lang/<código>.json` y `lang/<código>/*.php`.

## Tablas y acciones (obligatorio)

- Toda tabla de listado usa DataTables: `<table class="table table-hover align-middle w-100" data-datatable>` dentro de `card-body table-responsive` (`resources/js/app.js` la inicializa y traduce).
- Columnas sin orden: `class="no-sort"` en el `th`. Fechas y cantidades con texto llevan `data-order` con el valor crudo.
- Acciones: botones de icono `btn btn-sm portal-action portal-action-primary|danger` con `aria-label` y `title`.
- Eliminar o anular: el formulario lleva `data-confirm="mensaje"` y `data-confirm-button="texto"`; se abre el modal común. No uses `window.confirm`.
- Solo se elimina lo que no se ha usado; lo usado se desactiva o anula.

## Crear y editar en modal (obligatorio)

- Crear y editar se abren en un modal, nunca en una pantalla nueva: el enlace lleva `data-modal` (`<a href="..." data-modal>`).
- La vista del formulario empieza con `@extends(request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.home')`, así la URL directa sigue funcionando.
- El botón de volver lleva `data-modal-close`.
- El controlador no cambia: valida y redirige como siempre. `app.js` y `HandleModalRequests` muestran los errores dentro del modal y navegan al terminar.
- Los scripts del formulario usan eventos delegados (`jQuery(document).on`), porque el contenido se carga después.
- La pantalla de detalle (consultar) sí es una página.

## Patrones

Página interna (referencia: `resources/views/requests/index.blade.php`):

```blade
@extends('layouts.home')

@section('contenido')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <header class="mb-3">
            <h1 class="h4 fw-semibold mb-1">@lang('Title')</h1>
            <p class="text-body-secondary mb-0">@lang('Short description')</p>
        </header>

        <div class="card bg-surface border rounded-4">
            <div class="card-body p-3">
                ...
            </div>
        </div>
    </div>
@endsection
```

- **Look del portal:** moderno y neutro: fondo blanco, bordes finos en vez de sombras, esquinas `rounded-3`/`rounded-4`, texto compacto. El color de marca solo en acciones y acentos.
- **Tarjetas:** `card bg-surface border rounded-4`; contenedores de grupo `bg-body-tertiary`.
- **Títulos:** `h4 fw-semibold` para la página, `h6 fw-semibold` para secciones; texto secundario con `text-body-secondary`.
- **Botones:** `btn btn-primary` para la acción principal (una por bloque); `btn btn-light` o `btn btn-outline-primary` para las secundarias. En móvil, `w-100 w-md-auto` no existe en Bootstrap: usa `d-grid d-md-flex gap-2`.
- **Estado:** `badge rounded-pill` con colores `-subtle` y un icono, nunca solo color.
- **Estado vacío:** icono en círculo `bg-primary-subtle text-primary rounded-circle p-4`, etiqueta, título y una frase.
- **Tablas:** ver "Tablas y acciones".
- **Sombras:** solo en menús flotantes (`shadow-lg`) y elementos pequeños destacados (`shadow-sm`).

## Panel Filament

Usa solo componentes nativos de Filament. No le apliques este CSS.

## Modo oscuro

La parte pública **tiene** modo claro, oscuro y automático (`data-bs-theme` en `<html>`, guardado en `localStorage` como `portal-theme`). Filament queda aparte. Toda pantalla nueva debe verse bien en ambos temas.

- Tarjetas, barras y menús: `bg-surface`. No uses `bg-white`, `bg-light`, `btn-light` ni `text-dark`.
- Texto y bordes: `text-body`, `text-body-secondary`, `border`.
- Todo color propio en SCSS necesita valor claro y oscuro (`[data-bs-theme='dark']`), con las variables `$brand-dark-*` de `_brand.scss`.
- Logos: usa siempre `@include('partials.logos')`, nunca rutas de imagen fijas. Lee las carpetas de `LOGOS_LIGHT_PATH` y `LOGOS_DARK_PATH` (ordenadas por nombre de archivo). Sin pastillas, filtros ni recoloreado.
- El selector es `@include('partials.theme-switcher')`: no lo dupliques.
