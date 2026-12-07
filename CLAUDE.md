<laravel-boost-guidelines>
=== .ai/mobile-first rules ===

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

=== .ai/project rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
