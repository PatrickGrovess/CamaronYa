# Camarón Ya

Marketplace panameño para publicar servicios, recibir propuestas y gestionar una contratación de principio a fin. La interfaz está en español, usa USD y la zona horaria `America/Panama`.

## Requisitos

- Docker Desktop con Docker Compose v2 en Windows, macOS o Linux.
- Node.js y npm.
- Conexión a internet durante la primera ejecución para descargar la imagen MySQL y los paquetes del frontend/backend.

No hace falta instalar PHP, Composer ni MySQL en el equipo anfitrión. Los comandos siguientes se ejecutan desde la carpeta raíz del proyecto; funcionan igual en PowerShell, CMD, macOS y Linux.

## Inicio rápido

1. Asegúrate de que Docker Desktop esté iniciado.
2. En una terminal, desde la raíz del proyecto, inicia MySQL y Laravel:

   ```bash
   docker compose up -d --build
   ```

3. En la misma raíz, inicia Vite:

   ```bash
   npm run dev
   ```

   Mantén esta terminal abierta mientras uses la aplicación. El script instala las dependencias del frontend si aún no existen.

4. Abre <http://localhost:5173>.

En el primer arranque, Docker construye Laravel, inicializa MySQL, genera y conserva `APP_KEY`, espera a que la base esté disponible, aplica solo las migraciones pendientes y carga los datos locales de demostración. En siguientes arranques se conservan los datos; el proceso no ejecuta `migrate:fresh`.

Direcciones:

- Aplicación: <http://localhost:5173>
- Backend y health check: <http://localhost:8000> y <http://localhost:8000/up>
- API: <http://localhost:8000/api>

Vite envía `/api` y `/sanctum` al backend para que la SPA use la sesión y la protección CSRF de Sanctum en el mismo origen.

## Cuentas de demostración

Solo se siembran con `APP_ENV=local` y `SEED_DEMO=true`.

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador | `admin@camaronya.test` | `Demo2026!` |
| Cliente | `cliente@camaronya.test` | `Demo2026!` |
| Trabajador | `trabajador@camaronya.test` | `Demo2026!` |

El seeder crea 7 categorías, 10 perfiles de trabajadores, 5 clientes adicionales y 15 ofertas, más postulaciones, contratos, calificaciones y pagos de demostración. Es idempotente; el arranque nunca ejecuta `migrate:fresh`.

## Comandos útiles

```bash
# Detener contenedores sin borrar la base de datos
docker compose down

# Reconstruir imágenes y volver a iniciar
docker compose up -d --build

# Ver estado y logs
docker compose ps
docker compose logs -f backend mysql

# Pruebas del backend (SQLite en memoria; no modifica MySQL de demostración)
docker compose exec backend php artisan test --compact

# Compilar frontend y ejecutar el linter
npm run build
npm run lint
```

`docker compose down -v` elimina el volumen de MySQL y, por lo tanto, los datos persistentes.

Para detener solamente Vite, usa `Ctrl+C` en su terminal. Para detener backend y MySQL sin borrar información, ejecuta `docker compose down`. Para volver a iniciar los contenedores existentes, ejecuta `docker compose up -d`.

## Funciones principales

- Registro, inicio y cierre de sesión con sesiones protegidas por cookie HttpOnly, CSRF, límites de intentos y roles.
- Catálogo público de profesionales, categorías y ofertas con filtros.
- Publicación/edición/cancelación de ofertas, postulaciones únicas y comparación de perfiles.
- Contratación transaccional, rechazo de propuestas restantes, avance del trabajo, confirmación del cliente y calificación.
- Panel administrativo con estadísticas calculadas en la base de datos y CRUD de usuarios/categorías/ofertas.
- Desglose persistente de comisión 8% cliente + 4% trabajador. Cada registro está marcado `DEMO`; no se mueve dinero ni se conecta una pasarela.

## Documentación del examen

Consulta [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/DATABASE.md](docs/DATABASE.md), [docs/API.md](docs/API.md), [docs/SITE_MAP.md](docs/SITE_MAP.md), [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md), [docs/TESTING.md](docs/TESTING.md) y [docs/DEFENSE.md](docs/DEFENSE.md).
