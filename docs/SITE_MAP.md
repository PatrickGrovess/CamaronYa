# Mapa del sitio

```mermaid
flowchart TD
  Home[Inicio público /]
  Home --> Offers[Ofertas /ofertas]
  Offers --> Detail[Detalle /ofertas/:id]
  Home --> Workers[Profesionales /trabajadores]
  Workers --> WorkerProfile[Perfil /trabajadores/:id]
  Home --> Login[Iniciar sesión /ingresar]
  Home --> Register[Registro /registro]
  Login --> Panel{Rol de usuario}
  Register --> Panel
  Panel --> Client[Panel cliente /panel]
  Client --> MyJobs[Mis ofertas /panel/ofertas]
  Client --> Create[Publicar /panel/ofertas/nueva]
  Client --> Applications[Postulaciones /panel/postulaciones]
  Client --> Contracts[Contratos /panel/contratos]
  Client --> Profile[Perfil /panel/perfil]
  Panel --> Worker[Panel trabajador /panel]
  Worker --> Browse[Explorar ofertas /ofertas]
  Worker --> MyApplications[Mis postulaciones /panel/postulaciones]
  Worker --> Work[Mis trabajos /panel/contratos]
  Worker --> WorkerProfileEdit[Perfil profesional /panel/perfil]
  Panel --> Admin[Admin /admin]
  Admin --> Users[Usuarios /admin/usuarios]
  Admin --> Categories[Categorías /admin/categorias]
  Admin --> Jobs[Ofertas /admin/ofertas]
  Admin --> AllApplications[Postulaciones /admin/postulaciones]
  Admin --> AllContracts[Contratos /admin/contratos]
  Admin --> Payments[Pagos demo /admin/pagos]
  Admin --> Reviews[Calificaciones /admin/calificaciones]
```

## Rutas públicas

- `/`: landing dinámica con categorías, ofertas y perfiles obtenidos de la API.
- `/ofertas`, `/ofertas/:id`: catálogo filtrable y detalle; el botón de propuesta depende del rol.
- `/trabajadores`, `/trabajadores/:id`: directorio y perfiles públicos.
- `/ingresar`, `/registro`: sesión y alta (solo roles cliente/trabajador).

## Rutas privadas

- Cliente: `/panel`, `/panel/perfil`, `/panel/ofertas`, `/panel/ofertas/nueva`, `/panel/postulaciones`, `/panel/contratos`.
- Trabajador: `/panel`, `/panel/perfil`, `/panel/postulaciones`, `/panel/contratos`; `/ofertas` conserva navegación pública y habilita postulación con sesión.
- Administrador: `/admin` y `/admin/{usuarios,categorias,ofertas,postulaciones,contratos,pagos,calificaciones}`.

La SPA oculta rutas según sesión/rol y el backend repite las verificaciones con middleware, validación de estado y Policies.
