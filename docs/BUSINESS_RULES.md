# Reglas de negocio

## Ciclo de contratación

1. Un cliente activo publica una oferta `open`.
2. Un trabajador activo presenta una propuesta con mensaje; `UNIQUE(job_offer_id, worker_id)` bloquea duplicados.
3. El cliente dueño acepta una propuesta pendiente. Una transacción bloquea la oferta, vuelve a validar oferta y propuesta, marca `accepted`, rechaza el resto de propuestas pendientes y crea un contrato único.
4. El contrato empieza en `assigned`. El trabajador asignado lo inicia (`in_progress`) y marca el trabajo realizado (`awaiting_confirmation`).
5. El cliente dueño confirma el servicio (`completed`); entonces la oferta también queda `completed` y se registra fecha de finalización.
6. El cliente puede crear una sola reseña de 1 a 5 estrellas. El perfil público calcula el promedio sobre reseñas recibidas.

Las acciones de aceptar, retirar/rechazar propuestas, cancelar ofertas y transiciones del contrato bloquean filas en una transacción. Las restricciones únicas del esquema evitan un segundo contrato, reseña o pago aunque se repita una solicitud.

## Estados

| Recurso | Estados | Transiciones principales |
| --- | --- | --- |
| Oferta | `open`, `assigned`, `in_progress`, `completed`, `cancelled` | `open → assigned → in_progress → completed`; cliente puede `open → cancelled` |
| Postulación | `pending`, `accepted`, `rejected`, `withdrawn` | Cliente dueño acepta/rechaza; trabajador autor retira mientras oferta abierta |
| Contrato | `assigned`, `in_progress`, `awaiting_confirmation`, `completed`, `cancelled` | Trabajador inicia/entrega; cliente confirma |

Se valida la transición en el backend. La oferta solo puede asociarse a un contrato (`UNIQUE contracts.job_offer_id`), y la fila de oferta se bloquea durante la asignación. El rechazo o retiro toma los mismos bloqueos para resolver carreras entre usuarios.

## Comisión de demostración

La comisión total es 12%: el cliente aporta 8% y el trabajador 4%. Para un servicio de `$25.00`:

| Parte | Monto |
| --- | ---: |
| Servicio | $25.00 |
| Comisión cliente (8%) | $2.00 |
| Total referencial cliente | $27.00 |
| Comisión trabajador (4%) | $1.00 |
| Neto referencial trabajador | $24.00 |
| Ingreso referencial plataforma | $3.00 |

Solo se guarda un registro de desglose con `mode=demo` y `status=simulated`. No se capturan tarjetas, no hay billetera y no se procesa dinero real. El cobro/comisión no debe mostrarse como pagado.

## Seguridad y datos

- El visitante solo ve categorías activas, ofertas abiertas y perfiles disponibles sin correo ni teléfono.
- El registro permite `client` o `worker`; el rol administrador no es elegible en el cliente ni en el servidor.
- El servidor valida con Form Requests. El frontend no concede permisos.
- `EnsureRole`, `EnsureActive` y Policies verifican rol, cuenta activa y propiedad. El trabajador no puede cambiar `is_verified`; solo admin usa el endpoint específico.
- Al eliminar usuarios con historial se suspende su cuenta para preservar relaciones. Una categoría con perfiles/ofertas se desactiva.
- La sesión usa cookie HttpOnly y CSRF; el login está limitado a 5 intentos por minuto.
- Los datos y credenciales de demostración solo se insertan en entorno `local` si `SEED_DEMO=true`.
