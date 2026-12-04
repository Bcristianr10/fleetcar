---
name: corporate-ui
description: "Estilo visual corporativo del portal. Úsala SIEMPRE antes de crear o modificar cualquier vista Blade, componente, partial, correo o archivo SCSS de la parte pública (login, páginas internas, navbar, tarjetas, tablas, formularios, estados vacíos), aunque el usuario no mencione diseño ni estilos."
---

# UI corporativa

Estética ejecutiva y sobria: azul marino, gris pizarra, fondo blanco humo, Inter y sombras suaves.

## Referencias (léelas antes de crear algo parecido)

- Página interna y estado vacío: `resources/views/requests/index.blade.php`
- Barra superior: `resources/views/partials/topbar.blade.php`
- Acceso (pantalla no autenticada): `resources/views/auth/login.blade.php` y `resources/scss/login.scss`

## Reglas de estilo

1. Primero clases y componentes de Bootstrap 5.3. CSS propio solo si Bootstrap no lo resuelve.
2. El CSS propio va en SCSS, nunca en bloques `<style>` ni en atributos `style`. Estilos compartidos en `resources/scss/app.scss`; los de una sola pantalla en su propio `.scss`, registrado en `vite.config.js` y cargado con `@push('css')`.
3. Colores: solo las variables de `resources/scss/_brand.scss` o las utilidades del tema (`text-primary`, `bg-primary-subtle`, `text-body-secondary`). No escribas colores hexadecimales nuevos en vistas.
4. La fuente Inter ya se carga en `layouts.main`. No añadas otras fuentes ni dependencias.
5. Iconos FontAwesome classic: `<i class="fa-solid fa-clock"></i>`.
6. Textos en inglés con `@lang()`, y su traducción en `lang/es.json`.
7. Mobile first: diseña desde 360px y cumple la guía `mobile-first`.

## Patrones

Página interna:

```blade
@extends('layouts.home')

@section('contenido')
    <div class="container py-4 py-md-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-8">
                <h1 class="h3 fw-semibold mb-4">@lang('Title')</h1>

                <div class="card bg-surface border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">
                        ...
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
```

- **Tarjetas:** `card bg-surface border-0 shadow-sm rounded-4`.
- **Títulos:** `h3 fw-semibold` para la página, `h4 fw-semibold` o `h5 fw-semibold` para secciones; texto secundario con `text-body-secondary`.
- **Botones:** `btn btn-primary` para la acción principal (una por bloque); `btn btn-light` o `btn btn-outline-primary` para las secundarias. En móvil, `w-100 w-md-auto` no existe en Bootstrap: usa `d-grid d-md-flex gap-2`.
- **Estado:** `badge rounded-pill` con colores `-subtle` y un icono, nunca solo color.
- **Estado vacío:** icono en círculo `bg-primary-subtle text-primary rounded-circle p-4`, etiqueta, título y una frase.
- **Tablas:** `table table-hover align-middle` dentro de `table-responsive`, dentro de una tarjeta.
- **Sombras:** `shadow-sm` en tarjetas, `shadow` en menús, `topbar-shadow` en la barra superior. Evita bordes de color gruesos.

## Panel Filament

Usa solo componentes nativos de Filament. No le apliques este CSS.

## Modo oscuro

La parte pública **tiene** modo claro, oscuro y automático (`data-bs-theme` en `<html>`, guardado en `localStorage` como `portal-theme`). Filament queda aparte. Toda pantalla nueva debe verse bien en ambos temas.

- Tarjetas, barras y menús: `bg-surface`. No uses `bg-white`, `bg-light`, `btn-light` ni `text-dark`.
- Texto y bordes: `text-body`, `text-body-secondary`, `border`.
- Todo color propio en SCSS necesita valor claro y oscuro (`[data-bs-theme='dark']`), con las variables `$brand-dark-*` de `_brand.scss`.
- Logos: usa siempre `@include('partials.logos')`, nunca rutas de imagen fijas. Lee las carpetas de `LOGOS_LIGHT_PATH` y `LOGOS_DARK_PATH` (ordenadas por nombre de archivo). Sin pastillas, filtros ni recoloreado.
- El selector es `@include('partials.theme-switcher')`: no lo dupliques.
