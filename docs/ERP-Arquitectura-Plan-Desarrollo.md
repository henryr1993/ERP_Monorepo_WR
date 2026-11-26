# ERP Modular — Arquitectura Técnica y Plan de Desarrollo
**Módulos iniciales:** Inventario · Facturación · Finanzas · RRHH
**Stack:** Vue.js (SPA) + Laravel (API REST) + MySQL + Power BI
**Rol:** Arquitecto de Software Principal / Consultor DevOps

---

## 0. Visión de Arquitectura General

```
┌─────────────────┐        HTTPS/JSON        ┌──────────────────────┐        ┌─────────────┐
│  Vue.js SPA      │ ───────────────────────▶ │  Laravel API (REST)   │ ─────▶ │ MySQL (OLTP) │
│  (Vite + Pinia)   │ ◀─────────────────────── │  Sanctum + RBAC        │ ◀───── │  Producción   │
└─────────────────┘                          └──────────────────────┘        └──────┬──────┘
                                                        │                             │ ETL / Réplica
                                                        │ Logs / Queue                │ (solo lectura)
                                                        ▼                             ▼
                                               ┌────────────────┐            ┌────────────────┐
                                               │ Redis (cache/  │            │  MySQL Réplica /│
                                               │ colas/sesiones)│            │  DW Reporting    │
                                               └────────────────┘            └───────┬─────────┘
                                                                                       ▼
                                                                              ┌────────────────┐
                                                                              │   Power BI      │
                                                                              │  (Gateway)      │
                                                                              └────────────────┘
```

**Decisiones clave de arquitectura:**
- **Monolito modular** en Laravel (no microservicios) para el MVP: cada módulo (Inventario, Facturación, Finanzas, RRHH) vive como un dominio aislado dentro de la misma app, con namespaces, migraciones y rutas propias. Esto reduce complejidad operativa inicial y permite extraer microservicios después si el crecimiento lo justifica.
- **Laravel Sanctum** (no Passport) para el SPA: Sanctum está diseñado específicamente para SPA + API first-party, es más liviano que Passport (que es para OAuth2 con terceros) y evita la sobre-ingeniería.
- **Integridad crítica en base de datos** (triggers/SPs), no solo en la capa de aplicación: el descuento de stock al facturar debe ser atómico e inviolable aunque alguien inserte datos directo en la BD o falle la app.

---

## A) Arquitectura de Carpetas

### A.1 Backend — Laravel (estructura por dominio/módulo)

```
erp-backend/
├── app/
│   ├── Domain/                          # Lógica de negocio por módulo
│   │   ├── Inventario/
│   │   │   ├── Models/ (Producto.php, Bodega.php, MovimientoStock.php)
│   │   │   ├── Services/ (StockService.php)
│   │   │   ├── Repositories/
│   │   │   └── Http/
│   │   │       ├── Controllers/ (ProductoController.php)
│   │   │       ├── Requests/ (StoreProductoRequest.php)
│   │   │       └── Resources/ (ProductoResource.php)
│   │   ├── Facturacion/
│   │   │   ├── Models/ (Factura.php, DetalleFactura.php)
│   │   │   ├── Services/ (FacturacionService.php, TimbradoService.php)
│   │   │   └── Http/...
│   │   ├── Finanzas/
│   │   │   ├── Models/ (CuentaPorCobrar.php, AsientoContable.php)
│   │   │   └── Http/...
│   │   └── RRHH/
│   │       ├── Models/ (Empleado.php, Nomina.php, Puesto.php)
│   │       └── Http/...
│   ├── Core/                             # Transversal: Auth, RBAC, Auditoría
│   │   ├── Models/ (User.php, Role.php, Permission.php)
│   │   ├── Http/Middleware/ (CheckPermission.php, AuditLog.php)
│   │   └── Services/ (PermissionService.php)
│   ├── Http/
│   │   └── Kernel.php
│   └── Providers/
├── database/
│   ├── migrations/
│   │   ├── 2026_01_01_000001_create_users_table.php
│   │   ├── 2026_01_01_000002_create_roles_permissions_tables.php
│   │   ├── 2026_01_02_000001_create_inventario_tables.php
│   │   ├── 2026_01_03_000001_create_facturacion_tables.php
│   │   └── 2026_01_03_000002_create_triggers.php   # via DB::unprepared
│   ├── seeders/ (RolesPermissionsSeeder.php, ModulosSeeder.php)
│   └── factories/
├── routes/
│   ├── api.php                           # agrupa por módulo con prefijos
│   └── api/ (inventario.php, facturacion.php, finanzas.php, rrhh.php)
├── config/ (sanctum.php, cors.php, permission.php)
├── tests/ (Feature/, Unit/)
└── .env.example
```

**Convenciones:**
- Rutas agrupadas por módulo con prefijo y middleware de permiso: `Route::prefix('inventario')->middleware(['auth:sanctum','permission:inventario.ver'])->group(...)`.
- Cada módulo expone su propio `RouteServiceProvider` parcial o se centraliza en `api.php` con `require`.
- Form Requests para toda validación de entrada (nunca validar en el controlador directamente).
- API Resources para toda salida (nunca `return $model` crudo — evita fuga de campos sensibles).

### A.2 Frontend — Vue.js (Vite + Pinia + Vue Router)

```
erp-frontend/
├── src/
│   ├── modules/
│   │   ├── inventario/
│   │   │   ├── views/ (ProductoListView.vue, ProductoFormView.vue)
│   │   │   ├── components/
│   │   │   ├── store/ (inventario.store.js — Pinia)
│   │   │   ├── services/ (inventario.api.js)
│   │   │   └── routes.js
│   │   ├── facturacion/ ...
│   │   ├── finanzas/ ...
│   │   └── rrhh/ ...
│   ├── core/
│   │   ├── auth/ (auth.store.js, login views, guards)
│   │   ├── rbac/ (usePermissions.js — composable para v-if de permisos)
│   │   ├── layout/ (AppShell.vue, Sidebar.vue dinámico según permisos)
│   │   └── http/ (axios.js con interceptores de token/401/419)
│   ├── router/ (index.js — combina routes.js de cada módulo + guards globales)
│   ├── stores/ (root Pinia setup)
│   └── App.vue
├── .env (VITE_API_URL=...)
└── vite.config.js
```

**Patrón de permisos en frontend:** el backend es la única fuente de verdad de autorización; el frontend solo oculta/deshabilita UI usando un composable `usePermissions()` que lee los permisos del usuario devueltos en `/api/me` tras el login. Nunca confiar en el frontend para seguridad real.

---

## B) Modelo de Datos Inicial

### B.1 Usuarios, Roles y Permisos (RBAC granular)

```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,          -- bcrypt/argon2id, nunca en claro
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL                -- soft delete: nunca borrar usuarios reales
) ENGINE=InnoDB;

CREATE TABLE roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,      -- ej: 'admin', 'facturador', 'bodeguero'
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE permissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(100) NOT NULL UNIQUE,     -- ej: 'inventario.editar', 'facturacion.anular'
    modulo VARCHAR(50) NOT NULL,             -- 'inventario','facturacion','finanzas','rrhh'
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE role_user (
    role_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, user_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE permission_role (
    permission_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (permission_id, role_id),
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

> Nota: usar Many-to-Many rol↔permiso (no permiso directo a usuario) mantiene el modelo simple de gobernar. Si más adelante necesitas excepciones puntuales por usuario, se agrega `permission_user` como tabla de "overrides".

### B.2 Inventario y Facturación (núcleo transaccional)

```sql
CREATE TABLE bodegas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    ubicacion VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE productos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    costo_unitario DECIMAL(12,2) NOT NULL DEFAULT 0,
    precio_venta DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE stock_por_bodega (
    producto_id BIGINT UNSIGNED NOT NULL,
    bodega_id BIGINT UNSIGNED NOT NULL,
    cantidad INT NOT NULL DEFAULT 0,
    PRIMARY KEY (producto_id, bodega_id),
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    FOREIGN KEY (bodega_id) REFERENCES bodegas(id),
    CONSTRAINT chk_stock_no_negativo CHECK (cantidad >= 0)
) ENGINE=InnoDB;

CREATE TABLE facturas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero_factura VARCHAR(30) NOT NULL UNIQUE,
    cliente_id BIGINT UNSIGNED NOT NULL,
    bodega_id BIGINT UNSIGNED NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    impuesto DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    estado ENUM('borrador','emitida','anulada') NOT NULL DEFAULT 'borrador',
    creado_por BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    FOREIGN KEY (bodega_id) REFERENCES bodegas(id),
    FOREIGN KEY (creado_por) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_factura (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    factura_id BIGINT UNSIGNED NOT NULL,
    producto_id BIGINT UNSIGNED NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(12,2) NOT NULL,
    subtotal_linea DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (factura_id) REFERENCES facturas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    CONSTRAINT chk_cantidad_positiva CHECK (cantidad > 0)
) ENGINE=InnoDB;

-- Bitácora de movimientos: fuente de verdad auditable de todo cambio de stock
CREATE TABLE movimientos_stock (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id BIGINT UNSIGNED NOT NULL,
    bodega_id BIGINT UNSIGNED NOT NULL,
    tipo ENUM('entrada','salida_venta','ajuste','devolucion') NOT NULL,
    cantidad INT NOT NULL,
    referencia_id BIGINT UNSIGNED NULL,       -- ej: factura_id
    referencia_tipo VARCHAR(50) NULL,         -- ej: 'factura'
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
```

### B.3 Trigger clave: descuento automático e integro de stock al facturar

El trigger se dispara al insertar una línea en `detalle_factura`. Valida stock disponible, lo descuenta de forma atómica y registra el movimiento — todo dentro de la misma transacción de la BD, sin depender de que el backend "recuerde" hacerlo:

```sql
DELIMITER $$

CREATE TRIGGER trg_after_insert_detalle_factura
AFTER INSERT ON detalle_factura
FOR EACH ROW
BEGIN
    DECLARE v_bodega_id BIGINT UNSIGNED;
    DECLARE v_stock_actual INT;

    -- Obtener la bodega de la factura asociada
    SELECT bodega_id INTO v_bodega_id
    FROM facturas
    WHERE id = NEW.factura_id;

    -- Bloquear la fila de stock para evitar condiciones de carrera
    SELECT cantidad INTO v_stock_actual
    FROM stock_por_bodega
    WHERE producto_id = NEW.producto_id AND bodega_id = v_bodega_id
    FOR UPDATE;

    IF v_stock_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No existe registro de stock para este producto en la bodega indicada';
    ELSEIF v_stock_actual < NEW.cantidad THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock insuficiente para completar la venta';
    END IF;

    -- Descontar stock de forma atómica
    UPDATE stock_por_bodega
    SET cantidad = cantidad - NEW.cantidad
    WHERE producto_id = NEW.producto_id AND bodega_id = v_bodega_id;

    -- Registrar el movimiento para auditoría/KPIs
    INSERT INTO movimientos_stock (producto_id, bodega_id, tipo, cantidad, referencia_id, referencia_tipo)
    VALUES (NEW.producto_id, v_bodega_id, 'salida_venta', NEW.cantidad, NEW.factura_id, 'factura');
END$$

DELIMITER ;
```

**Por qué así:**
- `SIGNAL SQLSTATE '45000'` aborta la transacción completa si no hay stock — Laravel recibirá una excepción de BD (`QueryException`) que debes capturar y traducir a un mensaje de negocio limpio en el `FacturacionService`.
- `FOR UPDATE` evita condiciones de carrera si dos facturas del mismo producto se procesan casi simultáneamente (row-level locking).
- La lógica vive en la BD porque es la última línea de defensa: incluso una migración de datos, un script batch, o un bug en el service de Laravel no podrán dejar el stock en negativo.
- En Laravel, esta llamada debe envolverse en `DB::transaction()` junto con la creación de la factura y sus detalles, para que si el trigger revierte, toda la operación se revierta (factura + detalle + stock son atómicos).

**Migración equivalente en Laravel** (los triggers no se declaran con el schema builder — se agregan vía `DB::unprepared`):

```php
// database/migrations/2026_01_03_000002_create_triggers.php
public function up(): void
{
    DB::unprepared("
        CREATE TRIGGER trg_after_insert_detalle_factura
        AFTER INSERT ON detalle_factura
        FOR EACH ROW
        BEGIN
            -- (mismo cuerpo SQL de arriba)
        END
    ");
}

public function down(): void
{
    DB::unprepared("DROP TRIGGER IF EXISTS trg_after_insert_detalle_factura");
}
```

---

## C) Seguridad: Middleware de Roles/Permisos

```php
// app/Core/Http/Middleware/CheckPermission.php
namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Uso en rutas: ->middleware('permission:inventario.editar')
     * Soporta múltiples permisos separados por coma (lógica OR):
     * ->middleware('permission:facturacion.anular,facturacion.admin')
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $requiredPermissions = explode(',', $permissions);

        // Se asume User::hasAnyPermission() consulta roles->permissions
        // con caché (ver PermissionService) para no golpear la BD en cada request.
        if (! $user->hasAnyPermission($requiredPermissions)) {
            return response()->json([
                'message' => 'No tiene permisos suficientes para esta acción.',
            ], 403);
        }

        return $next($request);
    }
}
```

```php
// app/Core/Services/PermissionService.php — caché de permisos por usuario
namespace App\Core\Services;

use Illuminate\Support\Facades\Cache;

class PermissionService
{
    public function permisosDe(int $userId): array
    {
        return Cache::tags(['permissions'])->remember(
            "user_permissions_{$userId}",
            now()->addMinutes(30),
            fn () => \App\Core\Models\User::find($userId)
                ->roles()->with('permissions')->get()
                ->pluck('permissions')->flatten()->pluck('codigo')->unique()->values()->all()
        );
    }

    // Invalidar caché al cambiar roles/permisos de un usuario o rol
    public function invalidar(int $userId): void
    {
        Cache::forget("user_permissions_{$userId}");
    }
}
```

**Registro del middleware** (`app/Http/Kernel.php` o `bootstrap/app.php` en Laravel 11+):
```php
$middleware->alias([
    'permission' => \App\Core\Http\Middleware\CheckPermission::class,
]);
```

**Uso en rutas:**
```php
Route::middleware(['auth:sanctum', 'permission:inventario.editar'])
    ->put('/inventario/productos/{producto}', [ProductoController::class, 'update']);
```

### C.1 Checklist de mitigación de vulnerabilidades OWASP

| Riesgo | Mitigación concreta |
|---|---|
| **Inyección SQL** | Eloquent/Query Builder con bindings parametrizados siempre; nunca concatenar SQL crudo; si se usa `DB::raw`, sanitizar o usar bindings explícitos. |
| **XSS** | Vue escapa por defecto (`{{ }}`); prohibir `v-html` con datos de usuario sin sanitizar (usar DOMPurify si es indispensable); backend con `Content-Security-Policy` vía middleware. |
| **CSRF** | Sanctum usa cookies SameSite + token CSRF (`/sanctum/csrf-cookie`) para el flujo SPA same-domain; para API pura entre dominios, usar tokens Bearer (no cookies) y CORS restringido a dominios conocidos. |
| **Hashing de credenciales** | `bcrypt` (default de Laravel) o `argon2id` vía `Hash::make()`; nunca MD5/SHA1; forzar rotación de password en primer login para usuarios creados por admin. |
| **Fuerza bruta / login** | `throttle` middleware en `/login` (ej. 5 intentos/minuto por IP+email); bloqueo temporal de cuenta tras N fallos. |
| **Exposición de datos** | API Resources explícitos (whitelist de campos), nunca serializar el modelo completo; ocultar `password`, `remember_token` con `$hidden`. |
| **Autorización rota (IDOR)** | Policies de Laravel además del middleware de permisos, para validar pertenencia (ej: un empleado no ve nóminas de otra sucursal aunque tenga el permiso genérico). |
| **Secretos** | `.env` fuera de git, gestor de secretos en producción (ej. variables de entorno del servidor/CI, no hardcodeados). |
| **Transporte** | HTTPS obligatorio (HSTS), cookies `Secure` + `HttpOnly` + `SameSite=Strict`. |

---

## D) Inteligencia de Negocio: Power BI y KPIs

### D.1 Estrategia de acceso a datos para Power BI (sin afectar producción)

**No conectar Power BI directo a la BD transaccional.** Opciones recomendadas, de menor a mayor madurez:

1. **Corto plazo — Réplica de solo lectura (MySQL Replication):** un esclavo (`replica-reporting`) recibe los cambios vía binlog replication. Power BI (con Gateway) consulta *solo* esta réplica. Cero impacto en el servidor de producción porque las queries pesadas de Power BI corren en otro servidor. Es la opción más simple de implementar sobre lo que ya tienes en Railway/XAMPP-equivalente en producción.

2. **Mediano plazo — Vistas materializadas / capa de reporting:** sobre la réplica, crear un esquema `reporting` con vistas SQL pre-agregadas (ej. `vw_ventas_diarias`, `vw_stock_valorizado`) que ya resuelven los JOINs pesados. Power BI consulta estas vistas, no las tablas crudas — reduce carga de cómputo en cada refresh.

3. **Largo plazo — ETL a Data Warehouse en esquema estrella:** un job programado (Laravel Scheduler + Jobs, o herramienta tipo Airbyte) extrae de la réplica y carga tablas de hechos/dimensiones (`fact_ventas`, `dim_producto`, `dim_tiempo`, `dim_cliente`) en una BD separada optimizada para analítica. Es lo ideal si el volumen crece o si necesitas histórico con SCD (slowly changing dimensions) — por ejemplo, ver el estado de un empleado "tal como era" en una fecha pasada.

**Recomendación práctica para el MVP:** empezar con la opción 1 + vistas simples de la opción 2. Es suficiente para KPIs gerenciales y no exige infraestructura adicional compleja.

### D.2 Matriz de los 6 KPIs de alto impacto

| # | KPI | Módulo | Fórmula lógica | Fuente de datos (para Power BI) |
|---|---|---|---|---|
| 1 | **Margen de utilidad bruta** | Finanzas / Ventas | `(Σ(precio_unitario - costo_unitario) × cantidad) / Σ(precio_unitario × cantidad) × 100` | `detalle_factura` JOIN `productos` (histórico de costo al momento de venta idealmente congelado en la línea, no recalculado con costo actual) |
| 2 | **Rotación de inventario** | Inventario | `Costo de mercancía vendida (periodo) / Valor promedio de inventario (periodo)` | `movimientos_stock` (tipo='salida_venta') + `stock_por_bodega` × `costo_unitario` |
| 3 | **Días de inventario disponible (DIO)** | Inventario | `365 / Rotación de inventario` | Derivado del KPI #2 |
| 4 | **Ticket promedio y ventas por período** | Facturación | `Σ total_factura / COUNT(facturas)` agrupado por día/semana/mes | `facturas` (estado='emitida') agrupado por `created_at` |
| 5 | **Cuentas por cobrar vencidas (DSO / Aging)** | Finanzas | `Σ saldo_pendiente` agrupado en buckets (0-30, 31-60, 61-90, +90 días) desde `fecha_vencimiento` | `cuentas_por_cobrar` (tabla a modelar en Finanzas: factura_id, monto, saldo, fecha_vencimiento) |
| 6 | **Costo laboral vs. ingresos (% de nómina sobre ventas)** | RRHH / Finanzas | `Σ nomina.total_pagado (periodo) / Σ facturas.total (periodo) × 100` | `nomina` JOIN `facturas` agrupado por mes |

**KPIs adicionales recomendados** (para roadmap post-MVP, no en el Sprint 1): rotación de personal (altas−bajas/plantilla promedio), quiebres de stock (stock=0 con demanda activa), tiempo promedio de facturación a cobro, top 10 productos por margen (no solo por volumen).

> Nota de diseño: para que el KPI #1 sea correcto históricamente, `detalle_factura` debe guardar el `costo_unitario` vigente al momento de la venta (agregar esa columna), porque si `costo_unitario` en `productos` cambia después, el margen histórico se distorsionaría si se recalcula con el costo actual.

---

## E) Plan de Trabajo Ágil — Sprint 1: Core del Sistema y Seguridad

**Objetivo del sprint:** dejar operativo el esqueleto de autenticación, RBAC granular y la base de datos núcleo (Usuarios/Roles + Inventario/Facturación), listo para que Sprint 2 construya funcionalidad de negocio sobre una base segura.

**Duración sugerida:** 2 semanas.

| # | Historia de Usuario | Criterios de Aceptación |
|---|---|---|
| 1 | **Como DevOps**, quiero el entorno base del proyecto (Laravel + Vue + MySQL + Sanctum) configurado, para que el equipo pueda desarrollar sobre una base común. | - Repo backend y frontend creados con estructura de carpetas por módulo definida.<br>- `.env.example` documentado.<br>- CORS configurado solo para el dominio del frontend.<br>- README con pasos de instalación local (XAMPP/Docker). |
| 2 | **Como administrador**, quiero un sistema de login seguro con Sanctum, para acceder al ERP con mis credenciales. | - Endpoint `POST /api/login` valida credenciales y retorna token Sanctum.<br>- Password hasheado con bcrypt, nunca expuesto en respuestas.<br>- Rate limiting de 5 intentos/min por IP+email.<br>- Endpoint `POST /api/logout` revoca el token actual. |
| 3 | **Como administrador**, quiero gestionar Roles y Permisos granulares, para controlar qué puede hacer cada tipo de usuario. | - CRUD de `roles` y `permissions` vía API protegida por permiso `admin.roles`.<br>- Un rol puede tener N permisos (tabla pivote funcional).<br>- Seeder inicial crea roles base: `admin`, `facturador`, `bodeguero`, `rrhh`, `finanzas` con sus permisos por módulo. |
| 4 | **Como desarrollador**, quiero un middleware `permission:` reusable, para proteger cualquier ruta con una sola línea. | - Middleware registrado como alias `permission`.<br>- Soporta múltiples permisos con lógica OR.<br>- Retorna 401 si no autenticado, 403 si no autorizado (JSON estándar).<br>- Permisos del usuario cacheados y con invalidación al reasignar roles. |
| 5 | **Como arquitecto**, quiero las migraciones núcleo de Inventario y Facturación con sus constraints e integridad referencial, para garantizar datos consistentes desde el día uno. | - Migraciones de `productos`, `bodegas`, `stock_por_bodega`, `facturas`, `detalle_factura`, `movimientos_stock` ejecutan sin error (`migrate:fresh`).<br>- Constraints `CHECK` de cantidades no negativas activos.<br>- Foreign keys con `ON DELETE` explícito y correcto por tabla. |
| 6 | **Como negocio**, quiero que el stock se descuente automáticamente e íntegramente al emitir una factura, para que el inventario nunca quede desincronizado. | - Trigger `trg_after_insert_detalle_factura` creado vía migración.<br>- Insertar una línea de detalle con stock insuficiente lanza error controlado (no cae en 500 genérico; `FacturacionService` traduce a mensaje de negocio).<br>- Cada descuento genera un registro en `movimientos_stock`.<br>- Prueba de concurrencia: dos inserciones simultáneas del mismo producto no dejan stock negativo. |
| 7 | **Como usuario**, quiero un shell de aplicación en Vue con login, guard de rutas y sidebar dinámico según mis permisos, para navegar el ERP de forma segura. | - `AppShell.vue` renderiza sidebar solo con módulos donde el usuario tiene al menos un permiso.<br>- Router guard redirige a `/login` si no hay token válido.<br>- Interceptor de Axios maneja 401 (logout automático) y 403 (mensaje de "sin permiso"). |
| 8 | **Como QA/Auditoría**, quiero pruebas automatizadas del flujo de autenticación, RBAC y el trigger de stock, para asegurar que la base de seguridad no se rompa en sprints futuros. | - Tests Feature de Laravel: login exitoso/fallido, acceso denegado sin permiso, acceso concedido con permiso correcto.<br>- Test de integración del trigger (venta con stock suficiente vs. insuficiente).<br>- Pipeline CI corre los tests en cada push a `main`/`develop`. |
| 9 | **Como DevOps**, quiero un pipeline CI básico, para detectar errores antes de que lleguen a producción. | - GitHub Actions (o equivalente) corre `php artisan test` y `npm run build` en cada PR.<br>- Falla el pipeline si algún test rompe o el build de Vue falla. |

**Backlog explícitamente fuera del Sprint 1** (para no sobrecargar el core): CRUD completo de productos/facturas con UI final, módulo de Finanzas y RRHH funcional, integración Power BI, reportes. Esos entran en Sprint 2 y 3 una vez el cimiento de seguridad e integridad esté probado.

---

## Próximos pasos recomendados

1. Validar el modelo de roles/permisos contra los procesos reales de tu organización antes de fijar el seeder inicial (evita refactors costosos de RBAC después).
2. Definir si necesitas soporte multi-bodega/multi-sucursal desde ya (el modelo ya lo contempla vía `bodega_id`), porque afecta directamente el diseño de KPIs y de la réplica para Power BI.
3. Decidir el mecanismo de réplica MySQL disponible en tu infraestructura real (Railway, servidor propio, etc.) antes del Sprint donde se conecte Power BI — la disponibilidad de binlog replication varía según el proveedor.
