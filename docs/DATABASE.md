# Base de datos

MySQL 8.4 es el almacén de demostración. Las pruebas automatizadas configuran SQLite en memoria mediante `phpunit.xml`; no comparten ni limpian la base de demostración.

```mermaid
erDiagram
  USERS ||--o| WORKER_PROFILES : tiene
  CATEGORIES ||--o{ WORKER_PROFILES : especializa
  USERS ||--o{ JOB_OFFERS : publica
  CATEGORIES ||--o{ JOB_OFFERS : clasifica
  JOB_OFFERS ||--o{ APPLICATIONS : recibe
  USERS ||--o{ APPLICATIONS : presenta
  JOB_OFFERS ||--o| CONTRACTS : asigna
  APPLICATIONS ||--o| CONTRACTS : origina
  USERS ||--o{ CONTRACTS : cliente
  USERS ||--o{ CONTRACTS : trabajador
  CONTRACTS ||--o| REVIEWS : recibe
  USERS ||--o{ REVIEWS : evalua
  USERS ||--o{ REVIEWS : es_evaluado
  CONTRACTS ||--o| PAYMENTS : desglose_demo
  USERS ||--o{ SESSIONS : autentica

  USERS { bigint id PK; string name; string email UK; string password; string role; string phone; string status }
  CATEGORIES { bigint id PK; string name; string slug UK; string icon; boolean is_active }
  WORKER_PROFILES { bigint id PK; bigint user_id FK_UK; bigint category_id FK; string province; string location; decimal hourly_rate; boolean is_verified }
  JOB_OFFERS { bigint id PK; bigint client_id FK; bigint category_id FK; string title; decimal budget; date scheduled_date; string status }
  APPLICATIONS { bigint id PK; bigint job_offer_id FK; bigint worker_id FK; string status; string message; string unique_job_worker }
  CONTRACTS { bigint id PK; bigint job_offer_id FK_UK; bigint application_id FK_UK; bigint client_id FK; bigint worker_id FK; decimal agreed_amount; string status }
  REVIEWS { bigint id PK; bigint contract_id FK; bigint reviewer_id FK; bigint reviewed_user_id FK; int rating; string unique_contract_reviewer }
  PAYMENTS { bigint id PK; bigint contract_id FK_UK; decimal amount; decimal client_fee; decimal worker_fee; decimal platform_commission; decimal worker_amount; string status; string mode }
  SESSIONS { string id PK; bigint user_id; string ip_address; text payload; int last_activity }
```

## Restricciones clave

- `worker_profiles.user_id` identifica un único perfil por trabajador; `category_id` puede ser nulo mientras completa su perfil.
- `applications(job_offer_id, worker_id)` evita postulaciones duplicadas.
- `contracts.job_offer_id` y `contracts.application_id` son únicos: solo existe un contrato por oferta y por postulación aceptada.
- `reviews(contract_id, reviewer_id)` y `payments.contract_id` son únicos: no se duplican reseñas ni desglose por contratación.
- Las ofertas conservan cliente/categoría con borrado restringido; postulaciones y contratos conservan historial. El panel suspende usuarios con referencias y desactiva categorías referenciadas.
- Los estados se validan en servicios antes de cada transición, además de los `UNIQUE` y claves foráneas.
- Laravel aporta también `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches` y `failed_jobs`. El flujo MVP no consume colas ni almacena tokens de acceso personal de Sanctum.

## Tipos monetarios

Presupuesto, tarifa, contrato y desglose usan `DECIMAL(10,2)`. No hay columnas `FLOAT`. El servicio convierte el presupuesto a centavos enteros para calcular el 8% y 4% con redondeo al centavo y guarda los valores resultantes como decimales.
