# Arquitectura

## Vista general

Camarón Ya es un monorepositorio con una SPA React/Vite servida por el equipo anfitrión y un backend Laravel 12 más MySQL 8.4 ejecutados en contenedores. La SPA conserva las cookies de sesión y solicita JSON por el proxy de Vite. Sanctum identifica las solicitudes de la SPA de primera parte; Laravel conserva la sesión y aplica CSRF en operaciones de escritura.

```mermaid
flowchart LR
  Browser[Browser · React + TypeScript]
  Vite[Vite :5173 · Router · TanStack Query]
  Proxy[Vite proxy /api y /sanctum]
  Sanctum[Laravel 12 · Sanctum stateful · Policies · Form Requests]
  Controllers[Controllers API · Resources JSON]
  Services[Services de negocio]
  Repositories[Repositories de lectura]
  Models[Eloquent Models]
  MySQL[(MySQL 8.4 · volumen persistente)]
  Browser --> Vite --> Proxy --> Sanctum --> Controllers
  Controllers --> Services
  Controllers --> Repositories
  Services --> Models
  Repositories --> Models
  Models --> MySQL
  Proxy -. Cookie de sesión HttpOnly + CSRF .-> Browser
```

## Responsabilidades

- **Frontend**: React 19, TypeScript, Vite, React Router, TanStack Query, React Hook Form, Zod, Tailwind CSS 4, Lucide React y primitivas visuales locales con el patrón de composición shadcn/ui. El estado del servidor no se duplica en `localStorage`.
- **Controllers**: reciben peticiones, autorizan mediante Policies cuando corresponde y entregan Resources/respuestas HTTP. Las reglas críticas viven en servicios.
- **Form Requests**: validan registro, perfiles, ofertas, postulaciones y reseñas antes de tocar datos.
- **Services**: `AuthService` y `MarketplaceService` implementan autenticación, transiciones, transacciones y cálculo monetario.
- **Repository**: `MarketplaceRepository` agrupa consultas públicas filtradas de ofertas, perfiles y categorías.
- **Models**: relaciones Eloquent, casts y atributos calculados. La base relacional es la fuente de verdad.
- **Policies y middleware**: `JobOfferPolicy`, `ApplicationPolicy`, `EnsureRole` y `EnsureActive` limitan acceso por propiedad, rol y estado de cuenta.
- **Compose**: servicio `mysql` con health check y volumen; servicio `backend` Apache/PHP 8.3 que genera una clave persistente de desarrollo, espera a MySQL y corre `migrate` y seeders antes de servir.

## Decisiones de arquitectura

La asignación bloquea la fila de la oferta dentro de una transacción. Una restricción `UNIQUE` sobre `contracts.job_offer_id` constituye una segunda barrera contra contratos múltiples. Los importes usan `DECIMAL(10,2)`; el código calcula las comisiones en centavos enteros para evitar aritmética binaria de coma flotante.

Sanctum se usa en modo SPA stateful, no con tokens entregados al navegador. Las cookies y las sesiones funcionan a través del proxy Vite, y las rutas distinguen el contenido público del privado.

## Ejecución local

`docker compose up -d --build` construye los servicios. `npm run dev` comprueba las dependencias frontend y levanta Vite en `localhost:5173`. Para cambios de backend se reconstruye la imagen. El volumen `mysql-data` conserva registros tras `docker compose down` y reinicios.
