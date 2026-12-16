# Inicio de sesión: Microsoft 365 (Entra ID) y llaves de acceso

Describe lo implementado.

## 1. Quién entra y cómo
| Método | Para quién |
|---|---|
| Microsoft 365 | usuarios internos (`users.is_internal = true`) |
| Llave de acceso (Face ID, huella, Windows Hello) | quien la haya registrado en su perfil |
| Correo y contraseña (`POST /login`) | usuarios no internos |

> **Pendiente:** la pantalla `/login` **no muestra el formulario de correo y contraseña**; solo el botón de Microsoft, la llave de acceso y, en local, accesos de desarrollo. La ruta `POST /login` existe y funciona, pero un usuario no interno sin llave de acceso no tiene cómo entrar desde la pantalla.

## 2. Reglas
- No se crean usuarios automáticamente: el correo debe existir antes en `users`.
- Se rechaza si el usuario no existe, no es interno, está inactivo o su identificador de Microsoft no coincide con el ya vinculado.
- Un usuario interno que intente entrar con contraseña es rechazado y se le indica usar Microsoft 365.
- `POST /login` admite 6 intentos por minuto.
- Después de entrar, cada usuario va a la primera sección que sus permisos le permiten (`User::homePath()`); sin ninguna, a `/profile`.

## 3. Flujo SSO (`MicrosoftAuthController`)
1. `GET /auth/microsoft` redirige a Microsoft con los scopes `openid profile email User.Read` y un `state`.
2. `GET /portal/auth/microsoft/callback` valida el `state`, canjea el código y lee el perfil en Microsoft Graph.
3. Aplica las reglas anteriores, guarda `azure_id` y `sso_provider` e inicia la sesión.

## 4. Configuración (`.env`)
`AZURE_CLIENT_ID`, `AZURE_CLIENT_SECRET`, `AZURE_TENANT_ID`, `AZURE_REDIRECT_URI` (`${APP_URL}/portal/auth/microsoft/callback`), `AZURE_MOCK`, `AZURE_MOCK_EMAIL`.

> **Advertencia:** con `AZURE_MOCK=true` se entra sin contactar a Microsoft y sin contraseña (usa `AZURE_MOCK_EMAIL` o el primer usuario interno activo). El código no lo limita al entorno local: en producción debe ser `false`.

## 5. Administración de usuarios
En el portal (**Usuarios**): casilla "Usuario interno (Microsoft 365)". La contraseña es obligatoria al crear un usuario no interno.

## 6. Auditoría (`audit_logs`)
Módulo `auth`: `login`, `login_failed`, `login_sso_exitoso`, `login_sso_denegado`.
