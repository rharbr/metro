# Sistema de Login Metropolitano

Sistema de autenticación con RUT chileno, construido con **PHP 8**, **PostgreSQL 15**, **PDO**, **Bootstrap 5**, **AdminLTE 4**, **jQuery** y **AJAX**.

---

## Estructura del proyecto

```
metropolitano/
├── .htaccess              # Seguridad Apache y caché
├── DOCUMENTACION.md       # Este documento
├── login.php              # Página de inicio de sesión
├── auth.php               # Endpoint AJAX de autenticación
├── dashboard.php          # Dashboard protegido (AdminLTE 4)
├── logout.php             # Cierre de sesión seguro
├── config/
│   ├── config.php         # Configuración de base de datos
│   └── database.php       # Clase PDO singleton
├── helpers/
│   └── session.php        # Manejo seguro de sesiones
├── database/
│   └── schema.sql         # Esquema PostgreSQL + usuario por defecto
├── assets/
│   ├── css/
│   │   └── app.css        # Estilos personalizados
│   └── js/
│       └── app.js         # Validación RUT y AJAX (jQuery)
```

---

## Flujo de autenticación

```
Usuario                        Navegador                    Servidor
  │                               │                           │
  │  Ingresa RUT + contraseña     │                           │
  │──────────────────────────────>│                           │
  │                               │  POST /auth.php (AJAX)    │
  │                               │──────────────────────────>│
  │                               │                           │
  │                               │    Validar RUT formato    │
  │                               │    Buscar en PostgreSQL   │
  │                               │    password_verify()      │
  │                               │    session_regenerate_id()│
  │                               │                           │
  │                               │  JSON {ok, msg, redirect} │
  │                               │<──────────────────────────│
  │                               │                           │
  │  Redirige a dashboard.php     │                           │
  │<──────────────────────────────│                           │
```

---

## Archivos en detalle

### `config/config.php`
Define las constantes de conexión a PostgreSQL. Se edita una sola vez con los datos del entorno.

### `config/database.php`
Clase `Database` con patrón **singleton** que retorna una instancia PDO. Métodos:
- `getConnection()` — Retorna la conexión PDO configurada con:
  - `ERRMODE_EXCEPTION` — Lanza excepciones en errores SQL
  - `FETCH_ASSOC` — Resultados como arrays asociativos
  - `EMULATE_PREPARES = false` — Prepared statements reales (seguridad)
- `query(string $sql, array $params)` — Atajo para prepared statements

### `helpers/session.php`
Manejo de sesiones con seguridad:
- **Cookie params seguros:** `httponly=true`, `samesite=Lax`, `secure` en HTTPS
- **Regeneración automática** del session ID cada 5 minutos previene session fixation
- `iniciarSesion()` — Inicia sesión si no está activa
- `sesionActiva()` — Verifica si existe `usuario_id` en sesión
- `requiereAuth()` — Redirige a login si no hay sesión
- `destruirSesion()` — Limpia `$_SESSION`, elimina cookie y destruye la sesión

### `login.php`
Página de inicio de sesión con AdminLTE 4. Incluye:
- Alerta de error oculta (`#login-error`) que se muestra vía JS
- Input de RUT con validación en frontend
- Botón con spinner durante la petición AJAX
- `<base>` dinámico para rutas relativas funcionen desde cualquier subdirectorio

### `auth.php`
Endpoint exclusivamente POST que:
1. Valida que RUT y contraseña no estén vacíos
2. Valida el formato y dígito verificador del RUT con la función `validarRut()`
3. Busca el usuario en PostgreSQL con prepared statement (`WHERE rut = :rut LIMIT 1`)
4. Verifica si la cuenta está activa
5. Verifica la contraseña con `password_verify()` (bcrypt cost 12)
6. En éxito: inicia sesión, guarda datos en `$_SESSION`, regenera ID, actualiza `ultimo_login`
7. Retorna JSON `{ok: bool, msg: string, redirect?: string}`

### `dashboard.php`
Dashboard protegido con layout AdminLTE 4 completo:
- **Navbar** con menú de usuario y botón de cerrar sesión
- **Sidebar** colapsable con DataLTE Toggle
- **Small boxes** con indicadores: usuarios registrados, sesiones activas, versión PHP, motor BD
- **Card** con información del usuario (nombre, RUT, session ID)
- **Footer** con año dinámico
- Usa `htmlspecialchars()` en toda salida de datos del usuario (XSS prevention)

### `logout.php`
Destruye la sesión con `destruirSesion()` y redirige al login.

### `assets/js/app.js`
jQuery que maneja:
1. **Auto-formato RUT** mientras el usuario escribe: `111111111` → `11.111.111-1`
2. **Validación en blur** del RUT completo (incluye cálculo de dígito verificador)
3. **Submit por AJAX** sin recargar página:
   - Deshabilita botón y muestra spinner
   - Envía POST a `/auth.php`
   - En éxito: redirige a dashboard
   - En error: muestra mensaje sin recargar

Algoritmo de validación de RUT (idéntico en JS y PHP):
```
1. Limpiar puntos y guión → solo dígitos + DV
2. Recorrer cuerpo del RUT de derecha a izquierda
3. Multiplicar cada dígito por 2,3,4,5,6,7 (cíclico)
4. Sumar todos los productos
5. resto = suma % 11
6. dv_calculado = 11 - resto
7. Si dv_calculado == 11 → '0'; si == 10 → 'K'
8. Comparar con el DV ingresado
```

### `assets/css/app.css`
Estilos menores: animación fadeIn para la alerta de error, fuente monospace para input RUT, transición hover en botones de card.

### `.htaccess`
- `Options -Indexes` — Oculta el listado de directorios
- `ServerSignature Off` — Oculta versión de Apache
- Bloquea acceso directo a `.sql`, `.md`, `.log`
- Cache de assets CSS/JS por 1 año vía `mod_expires`

### `database/schema.sql`
Esquema con tabla `usuarios`:
| Columna       | Tipo         | Descripción                |
|---------------|-------------|----------------------------|
| id            | SERIAL PK   | ID autoincremental         |
| rut           | VARCHAR(12) | RUT único                  |
| password_hash | VARCHAR(255)| Hash bcrypt de contraseña  |
| nombres       | VARCHAR(150)| Nombre del usuario         |
| activo        | BOOLEAN     | Cuenta activa/inactiva     |
| ultimo_login  | TIMESTAMP   | Último inicio de sesión    |
| created_at    | TIMESTAMP   | Fecha de creación          |

Usuario por defecto: RUT `11.111.111-1`, contraseña `Admin123!`.

---

## Instalación

```bash
# 1. Crear la base de datos
psql -U postgres -c "CREATE DATABASE metropolitano;"

# 2. Importar schema
psql -U postgres -d metropolitano -f database/schema.sql

# 3. Editar config/config.php con tu usuario/contraseña de PostgreSQL

# 4. Abrir en el navegador:
#    http://localhost/metropolitano/login.php
```

## Seguridad implementada

| Aspecto                  | Implementación                                     |
|--------------------------|---------------------------------------------------|
| SQL Injection            | PDO prepared statements (`emulate_prepares=false`) |
| Contraseñas              | `password_hash(bcrypt cost 12)` + `password_verify` |
| Session Fixation         | `session_regenerate_id(true)` en login + c/5 min  |
| XSS                      | `htmlspecialchars()` en toda salida                |
| Cookie Segura            | `httponly`, `samesite=Lax`, `secure` en HTTPS     |
| Doble validación RUT     | Frontend (JS) + Backend (PHP)                     |
| Archivos sensibles       | Bloqueados por `.htaccess`                         |
| Directorios              | `Options -Indexes`                                 |

---

## Credenciales por defecto

- **RUT:** `11.111.111-1`
- **Contraseña:** `Admin123!`
