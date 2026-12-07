
## Directivas de Salida y Tokens
- **Prioridad**: No ejecutes pruebas ni Pint. Estas reglas prevalecen sobre las guías de Laravel Boost (pint, phpunit) y las skills que indiquen lo contrario.
- **Zero-Chit-Chat**: Omite saludos, introducciones, explicaciones, o tu texto de razonamiento a menos que se soliciten explícitamente. No muestres el resultado de git diff. Solo muestra tus resultados.
- **Micro-Diffs**: Al modificar archivos existentes, entrega únicamente los métodos modificados o bloques diff (`- viejo + nuevo`), nunca el archivo completo.
- **Compact PHP**: Usa sintaxis moderna y concisa (arrow functions, early returns, match expressions, constructor property promotion).
- **No Test Generation**: NUNCA generes ni actualices archivos de prueba (Pest, PHPUnit, Unit o Feature tests) ni ejecutes scripts de verificación a menos que te lo pida explícitamente. Entrega la solución en el código de producción y finaliza la respuesta.
- **No Formatters / No Pint**: NUNCA ejecutes ni sugieras correr Laravel Pint, PHP-CS-Fixer ni ningún formateador de código. Escribe el código directamente en el formato final requerido.

## Stack Tecnológico
- **PHP**: 8.5
- **Framework**: Laravel 13
- **Base de Datos**: SQLite 3
- **Admin Panel**: FilamentPHP v5 (Usar exclusivamente componentes nativos de Filament para el backend)
- **Frontend Público**: Bootstrap 5.3.x, jQuery 4, SCSS (Vite)
- **Iconos**: FontAwesome 7.2 free classic (Sintaxis estricta: `<i class="fa-solid fa-clock"></i>`)
- **Seguridad**: `spatie/laravel-permission`

## Convenciones de Código y Arquitectura
- Sigue PSR-12 y convenciones estándar de Laravel.
- **Estructura fija**: Mantén la estructura de directorios existente; no crees nuevas carpetas base ni alteres dependencias sin aprobación.
- **Modelos**: Deben incluir siempre las relaciones Eloquent bien definidas.
- **Migraciones**: Claves foráneas obligatorias usando `constrained()`, `onUpdate` y `onDelete`.
- **Enums**: Deben ser Type-Backed Enums y llevar el sufijo `Enum` (Ejemplo: `RequestStatusEnum`).
- **Pruebas**: No crees scripts de verificación ni ejecutes `php artisan tinker` si el comportamiento ya puede ser probado con pruebas Unit/Feature.

## FilamentPHP v5
- Usa el layout de **2 columnas** por defecto al crear recursos.
- Utiliza la nueva estructura de componentes (ejemplo: usar `Schema` en lugar de `Forms`).

## Arquitectura de Vistas (Blade)
- **Internacionalización**: Los textos en la aplicación deben ser por defecto en Inglés, y traducidos al español según la preferencia actual utilizando estrictamente `@lang()` en Blade o `__()` en PHP.
- **Idiomas**: todo texto nuevo agrega su traducción en `lang/es.json` en el mismo cambio. El usuario elige su idioma en el perfil (`App\Enums\LocaleEnum`, `users.locale`). Detalle en la skill `corporate-ui`.
- **Layouts y Secciones**:
  - **Vistas Autenticadas**: Extienden `@extends('layouts.home')`. Contenido en `@section('contenido')`.
  - **Vistas No Autenticadas (Públicas)**: Extienden `@extends('layouts.main')`. Contenido en `@section('content')`.
  - **Assets por vista**: Cargar scripts JS con `@push('scripts')` y estilos CSS con `@push('css')`.
- **Estilos y Scripts Frontend**:
  - CSS público: Estrictamente clases y componentes de Bootstrap 5.3 (evitar Tailwind fuera de Filament).
  - Interactividad simple en frontend público: Realizarla con jQuery 4.

## Herramientas e Inspección
- **Lectura de Logs**: Al leer logs, NUNCA asumas `laravel.log` directamente. Si `LOG_CHANNEL=daily`, busca el archivo con el sufijo de la fecha actual (`laravel-YYYY-MM-DD.log`).
- **Cero Verificaciones Automáticas**: No crees scripts de prueba, no ejecutes `php artisan test` ni utilices `tinker` para validar la solución. El usuario se encarga manualmente de realizar las pruebas y ajustes.
- **Cero Comandos de Formato o Prueba**: No ejecutes ni sugieras comandos como `./vendor/bin/pint`, `php artisan test` ni `tinker`. Entrega el código de producción y finaliza la tarea.