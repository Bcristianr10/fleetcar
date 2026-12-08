# Especificación Funcional: Integración de Login SSO con Microsoft 365 (Entra ID)

## 1. Objetivo General
Implementar el inicio de sesión único (Single Sign-On - SSO) mediante Microsoft 365 / Entra ID para usuarios internos (Compliance y Admin) desde la pantalla unificada de login, manteniendo la autenticación tradicional (correo y contraseña) para usuarios externos (Clientes y Proveedores).

---

## 2. Reglas de Negocio Estrictas
1. **Acceso Exclusivo para Usuarios Pre-registrados:**
   * **Sin Auto-provisionamiento (No JIT):** No se debe crear automáticamente ningún usuario que no exista previamente en la base de datos.
   * Únicamente podrán autenticarse mediante SSO aquellos usuarios cuyo correo electrónico esté registrado previamente en la tabla `users` con el indicador `is_internal = true`.
2. **Segregación de Autenticación:**
   * Si un usuario no registrado o con `is_internal = false` intenta autenticarse vía SSO, el callback debe denegar el acceso con un mensaje explicativo y registrar el evento en `audit_logs`.
   * Si un usuario interno (`is_internal = true`) intenta autenticarse mediante el formulario tradicional de usuario/contraseña, el sistema debe indicar que debe ingresar mediante Microsoft 365.
3. **Redirección Inteligente Post-Login:**
   * Al autenticarse (sea vía SSO o formulario tradicional):
     * Si el usuario tiene acceso al panel administrativo (`$user->canAccessPanel(filament()->getPanel('admin'))`), se redirige a `/admin`.
     * En caso contrario (usuarios externos con rol `User`), se redirige a `/requests`.

---

## 3. Configuración de Entorno (`.env`)

Asegurar la configuración y lectura de las siguientes variables de entorno:

```env
# Microsoft 365 / Entra ID SSO Credentials
AZURE_CLIENT_ID=your-azure-client-id
AZURE_CLIENT_SECRET=your-azure-client-secret
AZURE_TENANT_ID=your-azure-tenant-id
AZURE_REDIRECT_URI="${APP_URL}/portal/auth/microsoft/callback"

# Acceso simulado (solo desarrollo)
AZURE_MOCK=false
AZURE_MOCK_EMAIL=
```

> **Advertencia:** con `AZURE_MOCK=true` se inicia sesión sin contactar a Microsoft y sin contraseña (usa `AZURE_MOCK_EMAIL` o, si está vacío, el primer usuario interno activo). El código no lo limita al entorno local: en producción debe quedar en `false`.

Configurar en `config/services.php`:
```php
'azure' => [
    'client_id'     => env('AZURE_CLIENT_ID'),
    'client_secret' => env('AZURE_CLIENT_SECRET'),
    'redirect'      => env('AZURE_REDIRECT_URI'),
    'tenant'        => env('AZURE_TENANT_ID'),
],
```

---

## 4. Modificaciones al Modelo de Datos (Migración en `users`)

Añadir los siguientes campos a la tabla `users`:

| Campo | Tipo | Atributos | Descripción |
| :--- | :--- | :--- | :--- |
| `is_internal` | `BOOLEAN` | `DEFAULT false` | Identifica si el usuario requiere autenticación corporativa SSO. |
| `azure_id` | `VARCHAR(191)` | `NULLABLE`, `UNIQUE` | Guarda el `oid` / `sub` de Microsoft Entra ID. |
| `sso_provider` | `VARCHAR(50)` | `NULLABLE` | Nombre del proveedor (ej. `microsoft`). |
| `password` | `VARCHAR(255)` | `NULLABLE` | Se asigna automáticamente un hash aleatorio de 32 caracteres si no se suministra. |

---

## 5. Flujo de Autenticación SSO

### 5.1. Redirección
* **Ruta:** `/auth/microsoft`
* **Acción:** Redirigir al usuario al proveedor OAuth de Microsoft utilizando los scopes `openid`, `profile`, `email`.

### 5.2. Procesamiento del Callback
* **Ruta:** `/auth/microsoft/callback`
* **Lógica de Validación:**
  1. Recibir los datos del usuario devueltos por Microsoft (`email`, `azure_id`).
  2. Consultar la tabla `users` por `email`.
  3. **Validación 1 (Existencia):** Si el usuario NO existe, abortar autenticación, registrar en `audit_logs` y redirigir a `/login` con el mensaje de error: *"Acceso denegado."*
  4. **Validación 2 (Tipo de Usuario):** Si el usuario existe pero `is_internal == false`, denegar acceso con el mensaje: *"Acceso denegado."*
  5. **Validación 3 (Estado Activo):** Verificar que `active == true`. Si está inactivo, denegar acceso con el mensaje: *"Acceso denegado."*
  6. **Autenticación:**
     * Actualizar `azure_id` y `sso_provider` en la tabla `users` (si es la primera vez que ingresa).
     * Ejecutar `Auth::login($user)`.
     * Registrar evento `login_sso_exitoso` en `audit_logs`.
     * Redirigir a `/admin` si tiene permiso de acceso al panel, o a `/requests` en caso contrario.

---

## 6. Diseño de la Interfaz Unificada (`resources/views/auth/login.blade.php`)

La vista de inicio de sesión (`/login`) se estructura en dos secciones visualmente distinguidas:
1. **Sección Superior (Personal Interno):**
   * Botón destacado con estilo corporativo y logo de Microsoft: *"Iniciar sesión con Microsoft"*.
   * Leyenda orientativa: *"Acceso exclusivo para colaboradores y equipo de cumplimiento"*.
2. **Separador Visual:**
   * Línea divisoria con texto: *"o ingresa con tus credenciales de proveedor/cliente"*.
3. **Sección Inferior (Usuarios Externos):**
   * Formulario tradicional con campos `email` y `password`.
   * Botón: *"Ingresar al Portal"*.

---

## 7. Integración en Panel Administrativo (FilamentPHP v5)

En el recurso de gestión de usuarios (`UserResource`):
1. Incluir el campo tipo Toggle/Checkbox para `is_internal`.
2. Al crear un usuario interno:
   * Hacer opcional el campo de contraseña (si se omite, se genera automáticamente un hash de 32 caracteres aleatorios).
   * Exigir que el correo electrónico coincida con la cuenta institucional de M365.

---

## 8. Registro de Auditoría (`audit_logs`)

Utilizando la clase helper `App\Helpers\Audit::log()`, registrar los siguientes eventos dentro del módulo `auth`:
* `login_sso_exitoso`: Registra `user_id` del usuario autenticado, `ip_address` y descripción contextual.
* `login_sso_denegado`: Registra `user_id = 0`, `ip_address` y la descripción del motivo del rechazo (ej. *"Intento SSO con correo no pre-registrado: usuario@dominio.com"*).