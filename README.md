# AtmosMonitor

Air quality monitoring platform with three parts:

- **Public website** (`/`): live AQI map, station reports, pollutant breakdown, history and forecast charts, health guidance and the AQI scale.
- **Admin system** (`/admin`, sign in at **`/admin/login`**): manage monitored locations and ESP32 sensor devices.
- **Device API** (`/api/v1`): token-authenticated telemetry ingestion for ESP32 sensor nodes. Firmware is in [`firmware/esp32-atmosmonitor`](firmware/esp32-atmosmonitor).

| Layer | Technology |
|---|---|
| Backend | Laravel 13 (PHP 8.3), repository pattern + service layer |
| Frontend | React 19 via Inertia.js v3, Tailwind CSS v4, Vite, Leaflet (OpenStreetMap) |
| Database | MySQL 8.4 (MariaDB 10.4+ compatible) |
| Regional data | [Open-Meteo](https://open-meteo.com/) air-quality, weather and geocoding APIs (CAMS; no API key) |
| Ground data | ESP32 + PMS5003 + DHT22 nodes |
| Runtime / CI | Docker (nginx + php-fpm, non-root), docker compose, GitHub Actions → GHCR |

---

## Architecture

```
 Website / Admin (Inertia+React)       ESP32 nodes (HTTPS + bearer token)
            │                                     │
            ▼                                     ▼
 Controllers ─ FormRequests ─ Resources   AuthenticateDevice middleware ─ Api\V1 controller
            │                                     │
            ▼                                     ▼
 AirQualityService · DeviceService · TelemetryService       (app/Services)
            │                     │
            ▼                     ▼
 Repository contracts        AirQualityProviderInterface    (app/Contracts)
            │                     │
            ▼                     ▼
 Eloquent repositories       OpenMeteoAirQualityProvider
            │                     │
            ▼                     ▼
          MySQL               Open-Meteo APIs
```

- **Contracts** (`app/Contracts/Repositories`): `Location`, `AirQualityReading`, `Device`, `SensorReading` and `User` repositories, all extending a generic `RepositoryInterface`. Bindings live in `RepositoryServiceProvider`.
- **Services** hold all business logic; controllers and commands depend only on services.
- **DTOs** (`app/DataTransferObjects`) are immutable value objects passed between layers.
- **AQI**: `App\Services\Aqi\UsAqiCalculator` implements the 2024 US EPA PM2.5/PM10 breakpoints for sensor data; `App\Enums\AqiCategory` holds the categories and advice.

### Data model

| Table | Contents |
|---|---|
| `locations` | Monitored places (unique lat/lon), favourite flag, last sync |
| `air_quality_readings` | Hourly regional readings per location, unique `(location_id, measured_at)` |
| `devices` | ESP32 nodes: UUID, SHA-256 token hash, assigned location, last seen / IP / firmware, revoked flag |
| `sensor_readings` | Device telemetry (PM1.0/2.5/10, CO₂, TVOC, temperature, humidity, pressure, RSSI) with computed AQI, unique `(device_id, recorded_at)` |
| `users` | Admin accounts |

---

## Microservice architecture (cloud deployment)

The monolith above still runs as is (`docker-compose.yml`). For cloud deployment it is split with the **Strangler Fig** pattern: the Laravel app becomes the **core** service, and the device-traffic path is extracted into independently deployable, independently scaling NestJS services that communicate asynchronously through a message queue.

```
                       ┌────────────────────────── public ──────────────────────────┐
  Browser ────────────▶│  gateway (nginx on Azure/local, ALB rules on AWS)          │
  ESP32 ─── HTTPS ────▶│    /api/v1/telemetry, /api/v1/device  → ingestion          │
                       │    /api/internal/*                    → 404 (never public) │
                       │    everything else                    → core               │
                       └───────────┬───────────────────────────────────┬────────────┘
                                   │                                   │
                  ┌────────────────▼──────────┐   token lookup   ┌─────▼──────────────────────┐
                  │ ingestion (NestJS)        │──── (cached, ───▶│ core (Laravel)             │
                  │ validate, rate-limit,     │  circuit breaker)│ website · admin · devices  │
                  │ enqueue, 202 Accepted     │                  │ locations · AQI · sync     │──▶ MySQL: atmosmonitor
                  └────────────────┬──────────┘                  │ /api/internal/v1           │
                                   │ telemetry.received          └─────▲──────────────┬───────┘
                                   │ device.heartbeat                  │ persist      │ alert feed (deferred,
                  ┌────────────────▼──────────┐   ┌────────────────────┴───┐          │ degrades gracefully)
                  │ queue: telemetry (+ DLQ)  │──▶│ processor (NestJS)     │   ┌──────▼─────────────────┐
                  └───────────────────────────┘   │ queue worker, scales   │   │ alerts (NestJS)        │
                                                  │ on backlog             │   │ de-dup + cooldown,     │──▶ MySQL: alerts
                                                  └────────────┬───────────┘   │ webhook notifications  │
                                                               │               └──────▲─────────────────┘
                                                               │ aqi.threshold_exceeded│
                                                  ┌────────────▼───────────┐           │
                                                  │ queue: alerts (+ DLQ)  │───────────┘
                                                  └────────────────────────┘
```

| Service | Tech | Owns | Scales on |
|---|---|---|---|
| `gateway` | nginx (Azure, local) / ALB rules (AWS) | Routing, per-IP rate limit, correlation IDs | HTTP |
| `core` | Laravel 13 (this app) | Users, locations, devices, readings (`atmosmonitor` DB) | HTTP / CPU |
| `ingestion` | NestJS 12 ([services/src/ingestion](services/src/ingestion)) | Nothing (stateless edge) | Requests |
| `processor` | NestJS 12 ([services/src/processor](services/src/processor)) | Nothing (queue worker) | **Queue length** (KEDA / CloudWatch) |
| `alerts` | NestJS 12 ([services/src/alerts](services/src/alerts)) | Alert history (`alerts` DB) | HTTP |

**Patterns used, and where to find them:**

| Pattern | Implementation |
|---|---|
| API gateway | [services/gateway/default.conf.template](services/gateway/default.conf.template), [infra/terraform/aws/alb.tf](infra/terraform/aws/alb.tf) |
| Queue-based load levelling / async messaging | ingestion → `telemetry` queue → processor ([telemetry.controller.ts](services/src/ingestion/telemetry.controller.ts), [telemetry.consumer.ts](services/src/processor/telemetry.consumer.ts)) |
| Ports & adapters (cloud portability) | One `MessageBroker` interface with RabbitMQ / Azure Service Bus / SQS / in-memory drivers ([services/src/messaging](services/src/messaging)), chosen by `BROKER_DRIVER` |
| At-least-once delivery + idempotent consumers | Core upserts on `(device_id, recorded_at)`; alerts uses `INSERT IGNORE` on `(device_uuid, recorded_at)`; timestamps are fixed at the edge |
| Retry with backoff + dead-letter queue | `PermanentFailure` → DLQ immediately; other errors → exponential backoff, DLQ after 5 deliveries |
| Circuit breaker + cache + stale-if-error | [device-authenticator.ts](services/src/ingestion/device-authenticator.ts) around core's token lookup |
| Graceful degradation | The admin dashboard's alert feed is an Inertia deferred prop with a timeout ([AlertFeedService.php](app/Services/AlertFeedService.php)) |
| Database per service | `atmosmonitor` (core) and `alerts` (alerts service) schemas |
| Versioned message contracts | [services/src/messaging/contracts.ts](services/src/messaging/contracts.ts) |
| Correlation IDs | `X-Request-ID` flows gateway → ingestion → message envelope → processor → core / alerts, in JSON logs |
| Health probes | `/health` (liveness) and `/health/ready` (dependencies) on every NestJS service |
| Cloud-native scheduling | Container Apps Jobs (Azure), EventBridge Scheduler → Fargate tasks (AWS); migrations run as a release job |
| Passwordless cloud auth | Azure managed identity per service with queue-scoped RBAC; an AWS IAM task role per service |

The **device contract is unchanged**: ESP32 firmware calls the same `/api/v1/telemetry` and gets the same JSON. The only difference is that `accepted` now means "queued" (HTTP 202).

### Run the microservice stack locally

```bash
cp .env.microservices.example .env.microservices   # fill APP_KEY, passwords, ATMOS_INTERNAL_TOKEN
make ms-up                                          # gateway on http://localhost:8080, RabbitMQ UI on :15672
make ms-admin EMAIL=you@example.com                 # first admin account
make ms-scale N=3                                   # three processor replicas competing on one queue
```

### Microservice tests

```bash
cd services && npm ci && npm test       # Vitest: unit tests + ingestion HTTP e2e (in-memory broker)
```

### Load testing (k6)

```bash
php artisan atmos:loadtest:devices 200                                  # writes loadtest/devices.json (git-ignored)
k6 run -e BASE_URL=http://localhost:8080 -e PEAK_RPS=200 loadtest/k6/telemetry.js
```

Run the same test against the monolith (`docker-compose.yml`), the Azure deployment and the AWS deployment. Compare p95 latency, throughput, queue depth, time-to-drain and replica counts.

---

## Deploying to Azure (Container Apps)

[infra/terraform/azure](infra/terraform/azure) creates:
- a VNet and a Container Apps environment (Consumption plan);
- the apps: `gateway` (public HTTPS), `core`, `ingestion` and `alerts` (internal), and `processor` (no ingress, **KEDA scale-to-zero on queue length**);
- Container Apps Jobs: `migrate`, hourly `sync` and daily `prune`;
- Service Bus (Basic) with `telemetry` and `alerts` queues and built-in DLQs;
- a user-assigned managed identity per service, with queue-scoped roles;
- MySQL Flexible Server (B1ms) on a private subnet, with two databases;
- a Log Analytics workspace.

```bash
az login
cd infra/terraform/azure
cp terraform.tfvars.example terraform.tfvars      # subscription_id, image_registry = ghcr.io/<you>
rm backend.tf                                      # local state for a first try (keep it for CI)
terraform init && terraform apply
$(terraform output -raw migrate_command)           # run migrations
terraform output create_admin_command              # then run the printed command
```

## Deploying to AWS (ECS Fargate)

[infra/terraform/aws](infra/terraform/aws) creates:
- a VPC across 2 AZs;
- an ALB with path routing (the AWS API gateway);
- an ECS cluster running `core`, `ingestion`, `processor` and `alerts`, connected by **Service Connect**;
- SQS queues with redrive DLQs;
- RDS MySQL 8.4 (`db.t4g.micro`, TLS enforced, private subnets);
- Secrets Manager and a per-service IAM task role;
- autoscaling: ALB requests for ingestion, CPU for core, **SQS backlog step scaling** for processor;
- DLQ alarms;
- EventBridge Scheduler jobs for `sync` and `prune`.

```bash
aws configure            # or: aws sso login
cd infra/terraform/aws
cp terraform.tfvars.example terraform.tfvars      # image_registry = ghcr.io/<you>
rm backend.tf                                      # local state for a first try (keep it for CI)
terraform init && terraform apply
eval "$(terraform output -raw migrate_command)"    # run migrations as a one-off task
```

### CI/CD to both clouds

1. Push to `main`. `ci.yml` tests everything, validates both Terraform stacks, and pushes five images to GHCR: `atmosmonitor`, `atmos-gateway`, `atmos-ingestion`, `atmos-processor` and `atmos-alerts`. Make the packages public, or set the `REGISTRY_TOKEN` secret.
2. From the Actions tab, run **Deploy (Azure Container Apps)** or **Deploy (AWS ECS Fargate)** with an image tag. Both log in with **OIDC** (no stored cloud keys), run `terraform apply`, run migrations as a release step, then smoke-test `/health`.
   - Azure secrets: `AZURE_CLIENT_ID`, `AZURE_TENANT_ID`, `AZURE_SUBSCRIPTION_ID`, `TFSTATE_RESOURCE_GROUP` and `TFSTATE_STORAGE_ACCOUNT`. The client ID belongs to an app registration with a federated credential for this repo and the Owner role, or Contributor plus User Access Administrator.
   - AWS secrets: `AWS_DEPLOY_ROLE_ARN` (an IAM role trusting `token.actions.githubusercontent.com`) and `TFSTATE_BUCKET`, plus the repository variable `AWS_REGION`.
3. Tear down with the same workflow and `action: destroy`. **Destroy coursework environments when you are not using them.**

### Cost / security trade-offs (for the report)

| Decision | Why | Production alternative |
|---|---|---|
| AWS tasks in public subnets with public IPs (no NAT) | Saves about $32/month per NAT gateway. Security groups only admit the ALB and peer services | Private subnets + NAT gateway or VPC endpoints |
| Both services use the DB admin login in the cloud | Terraform can't create MySQL users on a private server without a network path | Per-service least-privilege users (done locally in `docker/mysql/init`) |
| Shared DB server, separate schemas | One managed server instead of two | A server per service |
| Shared internal bearer token | Simple, rotatable service-to-service auth | mTLS, or workload-identity tokens |
| Per-replica in-memory rate limiter | No Redis dependency | Redis-backed limiter |
| Service Bus Basic; KEDA uses a SAS rule | Cheapest tier; KEDA needs the queue's runtime properties | Standard tier + workload-identity KEDA auth |

Rough idle cost is an estimate only; check the pricing calculators.
- **Azure:** about $15–25/month (MySQL B1ms, plus gateway, core, ingestion and alerts at a minimum of 1 replica; the processor scales to 0).
- **AWS:** about $45–60/month (ALB, 4 Fargate tasks and RDS). On new accounts, RDS and part of the ALB fall in the 12-month free tier.

---

## Local development

Requirements: PHP 8.3+ (`pdo_mysql`), Composer 2, Node 24+, MySQL/MariaDB.

```bash
composer install
cp .env.example .env && php artisan key:generate
# CREATE DATABASE atmosmonitor CHARACTER SET utf8mb4;
php artisan migrate
php artisan db:seed              # demo data + local admin (admin@atmosmonitor.test / password)
php artisan atmos:sync           # pull real data for the seeded locations
npm ci
composer run dev                 # http://localhost:8000
```

To create a real admin account (any environment):

```bash
php artisan atmos:admin ops@example.com --name="Ops"   # prompts for a password (min. 12 chars)
```

### Commands

| Command | Purpose |
|---|---|
| `php artisan atmos:admin {email}` | Create an admin or reset its password |
| `php artisan atmos:sync [--location=ID]` | Fetch latest regional readings (exits 1 if any location fails) |
| `php artisan atmos:device:create "Name" [--location=ID]` | Register an ESP32 node and print its one-time token |
| `php artisan schedule:work` | Run the scheduler locally |
| `php artisan test` | Test suite (SQLite in-memory) |
| `vendor/bin/pint` | Format PHP code |

---

## ESP32 sensor nodes

1. Admin → **Devices** → *Register a device* (or use `atmos:device:create`). Copy the token, which is shown once and stored only as a hash.
2. Configure and flash the firmware: see [`firmware/esp32-atmosmonitor/README.md`](firmware/esp32-atmosmonitor/README.md).
3. Readings appear on the location's public page and in Admin → Devices. A device is shown as *offline* after 10 minutes of silence.

**API**

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/api/v1/telemetry` | One reading (top-level fields) or a batch (`readings[]`, max 100). Returns `202` with `server_time` and `report_interval_seconds`. |
| `GET` | `/api/v1/device` | Device identity and configuration; records a heartbeat |

Security:
- Per-device bearer tokens (`atm_…`) are stored only as SHA-256 hashes, and can be rotated or revoked instantly.
- Requests are rate-limited per device (`ATMOS_DEVICE_RATE_LIMIT`).
- Values are range-checked to reject sensor faults, and timestamps must fall within the last 7 days and no more than 5 minutes ahead.

---

## Configuration (`config/atmosmonitor.php`)

| Variable | Default | Description |
|---|---|---|
| `ATMOS_AIR_QUALITY_URL` / `ATMOS_WEATHER_URL` / `ATMOS_GEOCODING_URL` | Open-Meteo | Upstream API base URLs |
| `ATMOS_HTTP_TIMEOUT` / `ATMOS_HTTP_RETRIES` | `10` / `2` | Upstream timeout (s) and retries on 5xx/connection errors |
| `ATMOS_FORECAST_CACHE_TTL` / `ATMOS_WEATHER_CACHE_TTL` | `1800` / `900` | Cache lifetimes (s) |
| `ATMOS_READING_RETENTION_DAYS` | `30` | Regional and sensor readings older than this are pruned daily |
| `ATMOS_HISTORY_HOURS` | `168` | History window for charts |
| `ATMOS_DEVICE_REPORT_INTERVAL` | `60` | Report interval pushed to devices (s) |
| `ATMOS_DEVICE_RATE_LIMIT` | `30` | Device API requests per minute per device |

---

## Running with Docker

```bash
cp .env.docker.example .env.docker      # set APP_KEY, DB_PASSWORD, DB_ROOT_PASSWORD
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker exec app php artisan atmos:admin you@example.com
```

| Service | Role |
|---|---|
| `app` | nginx + php-fpm under supervisord (port 8080, non-root); runs migrations on start |
| `scheduler` | Same image running `schedule:work`: hourly sync, daily pruning. Run exactly one replica. |
| `mysql` | MySQL 8.4 with a named volume |

ESP32 nodes in production should use `https://<your-domain>/api/v1/telemetry` with the server's root CA in `ATMOS_ROOT_CA`.

---

## Health checks

| Endpoint | Type | Behaviour |
|---|---|---|
| `GET /up` | Liveness | 200 when the framework boots |
| `GET /health` | Readiness | JSON with database and cache checks + latency; **503** if any check fails (registered outside the session middleware) |

## Scheduled jobs

| Schedule | Task |
|---|---|
| Hourly at :05 | `atmos:sync` (`withoutOverlapping`, `onOneServer`) |
| Daily 02:30 UTC | `model:prune` for regional and sensor readings |

## CI/CD

`.github/workflows/ci.yml` runs these jobs:

1. **Lint:** Pint.
2. **Tests:** PHPUnit against MySQL 8.4.
3. **Frontend:** Vite build.
4. **Microservices:** NestJS type-check, Vitest and build.
5. **Terraform:** `fmt`, `init` and `validate` for Azure and AWS.
6. **Images:** a matrix of five images (core, gateway, ingestion, processor, alerts) built with Buildx and the GHA cache. Images are pushed to GHCR on `main` and `v*` tags, followed by a report-only Trivy scan.

Deployments are manual workflows, `deploy-azure.yml` and `deploy-aws.yml`. See [CI/CD to both clouds](#cicd-to-both-clouds).

## Testing

`php artisan test` runs the PHPUnit suite, and `cd services && npm test` runs the NestJS suite. All upstream HTTP is faked with `Http::fake` and `Http::preventStrayRequests`. The suite covers:
- AQI breakpoints and the EPA calculator.
- Provider mapping and failures.
- Admin authentication, including rate limiting and redirects.
- Location and device management, including token rotation and revocation.
- The telemetry API: authentication, validation, batching, idempotency and rate limits.
- The public pages, health probes, the sync command and data pruning.

## Attribution

- Regional data: [Open-Meteo](https://open-meteo.com/) (CAMS), CC BY 4.0.
- Map tiles: © OpenStreetMap contributors.
- AQI categories follow the US EPA scale. The guideline comparison uses the WHO 2021 24-hour PM2.5 value of 15 µg/m³.
