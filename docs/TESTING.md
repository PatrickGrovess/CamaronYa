# Pruebas y verificación

## Automatizadas

La suite del backend ejecuta migraciones sobre SQLite en memoria. `Tests\TestCase::createApplication()` fija el entorno `testing`, SQLite, sesiones/cache en memoria y la cola síncrona antes de iniciar Laravel; así, los tests no pueden limpiar ni alterar el MySQL de demostración aunque se ejecuten desde el contenedor.

Desde la raíz:

```bash
docker compose exec backend php artisan test --compact
npm run lint
npm run build
docker compose config --quiet
```

Resultados verificados:

- Backend local: **12 pruebas aprobadas, 76 aserciones**.
- Backend en Docker: **12 pruebas aprobadas, 76 aserciones**.
- Linter Oxlint: aprobado sin errores.
- `npm run build`: verificación de TypeScript y compilación Vite aprobadas.
- `docker compose config --quiet`: configuración válida.

La compilación muestra una advertencia no bloqueante: el paquete JavaScript principal queda en aproximadamente 558 KB minificados (164 KB gzip), por encima del umbral de 500 KB de Vite.

Las pruebas de flujo cubren registro y hashing, login, permisos por rol y propiedad, CRUD de categorías, creación de ofertas, postulaciones únicas, aceptación y contrato, estados del servicio, confirmación, calificaciones, importes/comisiones, prevención de pagos duplicados, estadísticas, suspensión/verificación administrativa y seeding local idempotente.

## Integración y persistencia

Se inició el stack con `docker compose up -d --build`. MySQL y Laravel quedaron saludables; Laravel aplicó las migraciones pendientes y cargó datos de demostración. La API `GET /api/home` respondió con categorías y ofertas persistidas.

Con Vite ejecutándose en `http://localhost:5173`, se solicitó la cookie CSRF, se inició sesión con la cuenta demo de cliente y se consultaron `/api/auth/me` y `/api/dashboard` a través del proxy. Los tres pasos protegidos respondieron HTTP 200.

Después de `docker compose restart backend`, el backend volvió a quedar saludable. Los registros antes y después conservaron los mismos totales:

| Tabla | Registros |
| --- | ---: |
| Usuarios | 17 |
| Categorías | 7 |
| Ofertas | 15 |
| Postulaciones | 28 |
| Contratos | 4 |
| Pagos demo | 4 |

La huella SHA-256 de la clave persistente de Laravel se mantuvo idéntica tras el reinicio. La base de datos usa el volumen `mysql-data`; `docker compose down` lo conserva. No se ejecuta `migrate:fresh` durante el arranque.
