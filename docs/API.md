# API REST

Prefijo: `/api`. JSON en español funcionalmente (los campos técnicos conservan sus nombres de base de datos). Los recursos paginados usan `data`, `links` y `meta`; respuestas de error siguen la estructura Laravel `{ message, errors? }`. La SPA llama al proxy de Vite para compartir origen. Antes del primer `POST`, `PUT`, `PATCH` o `DELETE`, solicita `/sanctum/csrf-cookie` y devuelve la cookie XSRF en `X-XSRF-TOKEN`.

## Público y autenticación

| Método | Ruta | Acceso | Uso |
| --- | --- | --- | --- |
| GET | `/home` | Público | Categorías, profesionales destacados y ofertas recientes |
| GET | `/categories` | Público | Categorías activas |
| GET | `/workers?q=&category_id=&province=` | Público | Perfiles disponibles paginados |
| GET | `/workers/{user}` | Público | Perfil público sin correo ni teléfono |
| GET | `/jobs?q=&category_id=&province=&min_budget=&max_budget=` | Público | Ofertas abiertas paginadas |
| GET | `/jobs/{jobOffer}` | Público/propietario | Detalle; la Policy protege ofertas privadas |
| GET | `/reviews?user_id=` | Público | Calificaciones paginadas |
| POST | `/auth/register` | Público · 5/min | `name,email,phone?,password,password_confirmation,role(client\|worker)` |
| POST | `/auth/login` | Público · 5/min | `email,password,remember?`; inicia sesión stateful |
| GET | `/auth/me` | Sesión | Usuario actual |
| POST | `/auth/logout` | Sesión | Invalida sesión y renueva token CSRF |

El rol admin no está permitido en el registro público.

## Cliente y trabajador

| Método | Ruta | Rol | Uso |
| --- | --- | --- | --- |
| GET/PUT | `/profile` | Sesión activa | Perfil de cuenta; el trabajador edita su perfil profesional |
| GET | `/dashboard` | Sesión activa | Indicadores y actividad propia por rol |
| GET | `/jobs/mine` | Cliente | Ofertas propias con conteo de propuestas |
| POST | `/jobs` | Cliente | Publica título, descripción, categoría, ubicación, presupuesto, fecha y requisitos |
| PUT/DELETE | `/jobs/{id}` | Cliente propietario | Edita oferta abierta; elimina solo si no tiene postulaciones |
| POST | `/jobs/{id}/cancel` | Cliente propietario | Cambia una oferta abierta a cancelada |
| GET | `/jobs/{id}/applications` | Cliente propietario/admin | Propuestas de una oferta |
| GET | `/applications` | Cliente/trabajador/admin | Recibidas, propias o todas según rol |
| POST | `/jobs/{id}/applications` | Trabajador | Crea una propuesta no duplicada |
| GET | `/applications/{id}` | Participante/admin | Detalle autorizado |
| POST | `/applications/{id}/accept` | Cliente propietario | Asigna y crea contrato/desglose demo; transaccional |
| POST | `/applications/{id}/reject` | Cliente propietario | Rechaza una propuesta pendiente |
| POST | `/applications/{id}/withdraw` | Trabajador autor | Retira una propuesta pendiente |
| GET | `/contracts` | Participante/admin | Historial paginado |
| POST | `/contracts/{id}/start` | Trabajador asignado | `assigned → in_progress` |
| POST | `/contracts/{id}/complete` | Trabajador asignado | `in_progress → awaiting_confirmation` |
| POST | `/contracts/{id}/confirm` | Cliente contratante | `awaiting_confirmation → completed` |
| POST | `/contracts/{id}/reviews` | Cliente contratante | `{ rating: 1..5, comment? }` tras confirmar |

Ejemplo de publicación y postulación:

```json
POST /api/jobs
{
  "category_id": 1,
  "title": "Reparación de fuga en cocina",
  "description": "Necesito reparar una tubería de agua en la cocina.",
  "province": "Panamá",
  "location": "Bella Vista",
  "budget": 25,
  "scheduled_date": "2026-12-10",
  "requirements": "Traer herramientas básicas."
}
```

```json
POST /api/jobs/1/applications
{ "message": "Tengo experiencia en reparaciones de plomería residencial." }
```

## Administración (`role:admin`)

| Método | Ruta | Uso |
| --- | --- | --- |
| GET | `/admin/stats` | Totales y serie mensual real de usuarios/ofertas |
| GET/POST | `/admin/users` | Lista filtrada por `q,role,status`; crea cuenta |
| PUT/DELETE | `/admin/users/{id}` | Edita cuenta; elimina si está libre o suspende si tiene historial |
| PATCH | `/admin/workers/{id}/verification` | `{ is_verified: boolean }` |
| GET/POST | `/admin/categories` | Catálogo y alta |
| PUT/DELETE | `/admin/categories/{id}` | Edición; borra sin referencias o desactiva con ellas |
| GET/PUT/DELETE | `/admin/offers` y `/admin/offers/{id}` | Búsqueda, edición/cancelación o borrado cuando sea seguro |
| GET | `/admin/applications` | Todas las postulaciones |
| GET | `/admin/contracts` | Contrataciones |
| GET | `/admin/reviews` | Calificaciones |
| GET | `/admin/payments` | Desgloses de demostración |

Los montos de pago no representan un cargo ni transferencia; su `mode` es `demo` y su `status` es `simulated`.
