# Guion de sustentación — 30 minutos

## Minutos 0–5 · Proyecto y arquitectura

**0:00–1:00 — Problema y solución.** “Camarón Ya conecta a clientes panameños con trabajadores independientes. El flujo incluye publicación, propuestas, selección, contrato, confirmación y calificación.” Aclare que la comisión es una simulación académica.

**1:00–2:00 — Tecnologías.** Señale React/Vite/TypeScript, Router, TanStack Query, React Hook Form/Zod y Tailwind en `frontend/src`; Laravel 12, Sanctum, Eloquent y MySQL en `backend`; Docker Compose en la raíz.

**2:00–3:00 — Diagrama.** Abra `docs/ARCHITECTURE.md`. Explique que React consulta JSON por el proxy Vite, Laravel valida/autoriza y MySQL guarda los registros. Las cookies de sesión viajan con CSRF.

**3:00–4:00 — Datos.** Abra `docs/DATABASE.md`. Recorra usuarios, perfiles, categorías, ofertas, postulaciones, contratos, reseñas y desglose de pago. Muestre las claves únicas de oferta y postulación que limitan asignaciones.

**4:00–5:00 — Inicio y roles.** Ejecute `docker compose up -d --build` y `npm run dev`; muestre el sitemap de `docs/SITE_MAP.md`. Explique que cliente/trabajador se registran y admin usa cuenta local de demostración.

## Minutos 5–15 · Código, API y seguridad

**5:00–7:00 — Rutas.** Abra `backend/routes/api.php`; señale rutas públicas, autenticadas y el grupo `admin`. Compare con el proxy de `frontend/vite.config.ts`.

**7:00–9:00 — Controllers, Requests, Resources.** Muestre `AuthController`, `JobOfferController` y `ApplicationController`; abra `StoreJobOfferRequest` y `JobOfferResource`. Destaque que el servidor excluye campos como `client_id`, `role` y `is_verified` de formularios públicos.

**9:00–11:00 — Services y transacciones.** Recorra `MarketplaceService::acceptApplication`: bloquea la oferta, comprueba estado/propiedad, acepta una propuesta, rechaza las pendientes, crea contrato y desglose en una transacción.

**11:00–12:00 — Models y relaciones.** Muestre `JobOffer`, `Application`, `Contract`, `Payment` y sus migraciones. Explique `DECIMAL`, llaves foráneas y restricciones `UNIQUE`.

**12:00–13:00 — Autenticación.** Muestre `bootstrap/app.php`, `config/sanctum.php`, `EnsureRole`, `EnsureActive` y Policies. Explique cookie HttpOnly, CSRF, rate limit y restricciones de propiedad.

**13:00–14:00 — Repositorio y panel admin.** Revise `MarketplaceRepository` y `AdminController::statsData`; las tarjetas y gráfica provienen de consultas a la base.

**14:00–15:00 — Pruebas.** Ejecute `docker compose exec backend php artisan test` y enseñe `backend/tests/Feature/MarketplaceFlowTest.php`; comente base SQLite en memoria.

## Minutos 15–25 · Demostración de extremo a extremo

**15:00–16:00 — Admin: lectura y filtros.** Ingrese con `admin@camaronya.test`; abra usuarios, categorías y ofertas. Muestre los conteos y filtros.

**16:00–18:00 — Admin: CRUD.** Cree una categoría temporal desde `/admin/categorias`, edítela y elimínela. Cree un usuario cliente, edite su estado y elimínelo sin referencias. En una categoría con ofertas use desactivar; en usuario con historial use suspender.

**18:00–19:00 — Persistencia.** Abra ofertas, seleccione una y modifique un dato desde el panel. Reinicie el backend con `docker compose restart backend`; muestre que los cambios se mantienen porque viven en el volumen MySQL.

**19:00–20:00 — Cliente publica.** Cierre sesión, ingrese como `cliente@camaronya.test` o cree una oferta con categoría, ubicación, presupuesto y fecha. Muestre su aparición en “Mis ofertas” y en catálogo público.

**20:00–21:00 — Trabajador postula.** Ingrese como `trabajador@camaronya.test`, abra ofertas y envíe el mensaje de propuesta. Intente repetirla para explicar el `UNIQUE`/error de validación.

**21:00–22:00 — Cliente contrata.** Vuelva a la cuenta cliente, revise la tarjeta del profesional y acepte. Muestre que la otra propuesta se rechaza y el contrato queda `assigned`.

**22:00–23:00 — Trabajador completa.** Vuelva al trabajador; inicie el servicio y márquelo realizado. El estado espera confirmación del cliente.

**23:00–24:00 — Confirmación y calificación.** Ingrese como cliente, confirme el servicio y deje una calificación. Vuelva al perfil y muestre promedio y reseña.

**24:00–25:00 — Auditoría admin.** Ingrese como administrador y consulte el contrato, reseña, estadísticas y el desglose de pago. Enfatice que el indicador dice `DEMO` y no hubo movimiento de fondos.

## Minutos 25–30 · Preguntas y cierre

Reserve cinco minutos para preguntas. Apóyese en las respuestas breves siguientes y navegue al archivo correspondiente si el docente pide evidencia.

## Preguntas posibles

1. **¿Por qué es Full-Stack?** React hace peticiones reales a una API Laravel que persiste en MySQL; las vistas leen los mismos registros creados por los formularios.
2. **¿Qué evita dos asignaciones a una oferta?** Una transacción toma `lockForUpdate` sobre la oferta, valida que siga abierta y la restricción `UNIQUE` de `contracts.job_offer_id` impide un segundo contrato.
3. **¿Qué pasa con postulaciones restantes?** El mismo commit que crea el contrato cambia las demás postulaciones `pending` a `rejected`.
4. **¿Por qué usar transacción?** La aceptación escribe estado de oferta, propuesta, contrato y pago. Si una escritura falla, Laravel revierte el conjunto.
5. **¿Cómo se autentica la SPA?** Sanctum stateful valida el origen de Vite; la cookie de sesión es HttpOnly y las escrituras necesitan XSRF.
6. **¿Por qué no guardar tokens en `localStorage`?** El MVP usa sesión por cookie same-site a través del proxy; reduce exposición de credenciales JavaScript y conserva protección CSRF.
7. **¿Dónde se aplican los roles?** `EnsureRole` en rutas y `EnsureActive` para cuentas; Policies verifican propiedad de ofertas/postulaciones.
8. **¿El frontend puede cambiar el rol?** No. El Request público solo acepta `client` o `worker`; role no forma parte de los datos editables del perfil. Admin se crea solo desde administración o seeder local.
9. **¿Cómo se evita alterar verificación?** El perfil público no acepta `is_verified`; solo el endpoint admin y `forceFill` del servicio administrativo pueden cambiarlo.
10. **¿Cómo se guardan importes?** `DECIMAL(10,2)` y cálculo interno en centavos enteros; no se usa `FLOAT`.
11. **¿Cómo se obtiene la comisión del ejemplo?** Para 2500 centavos, el 8% son 200 y el 4% son 100. El total plataforma es 300; el neto trabajador 2400.
12. **¿Se cobró ese pago?** No. `payments.mode=demo` y `status=simulated`; no hay pasarela ni datos de tarjeta.
13. **¿Qué garantiza que una semilla no duplique datos?** `updateOrCreate` por correo/slug/título y restricciones únicas en relaciones, contratos, reseñas y pago.
14. **¿Cómo se conservan datos al reiniciar?** MySQL usa `mysql-data`, y la clave de aplicación queda en `app-secrets`. `docker compose down` no elimina esos volúmenes.
15. **¿Cómo actualizar el esquema?** Crear una migración reversible y ejecutar `php artisan migrate`; el entrypoint aplica migraciones pendientes. Nunca usa `migrate:fresh`.
16. **¿Cómo se protege la información de contacto?** `UserResource` solo publica nombre y perfil; correo/teléfono se devuelven al propio usuario o admin.
17. **¿Qué ocurre al borrar cliente con historial?** Se suspende la cuenta y se preservan claves foráneas e historial.
18. **¿Qué ocurre al borrar una categoría usada?** Se desactiva; no se rompe el vínculo de perfiles u ofertas existentes.
19. **¿Cómo se validan peticiones?** Zod da respuesta temprana al usuario, pero Laravel Form Requests valida de nuevo en servidor.
20. **¿Cómo pruebas autenticación y negocio sin tocar la demo?** PHPUnit corre migraciones con `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`.
21. **¿Qué hace TanStack Query?** Cachea respuestas remotas e invalida dashboard, listas y contratos tras mutaciones.
22. **¿Por qué dividir Controller/Service/Repository?** El controller traduce HTTP, el service protege reglas/transacciones y el repository concentra consultas reutilizables.
23. **¿Qué funcionalidad queda fuera del MVP?** Pasarela real, chat en vivo, GPS, aplicación nativa y verificación biométrica.
24. **¿Cómo evita acceso un trabajador a oferta privada de otro cliente?** Las ofertas abiertas son públicas; Policies y consultas de aplicaciones/contratos solo exponen datos de participantes para recursos privados.
