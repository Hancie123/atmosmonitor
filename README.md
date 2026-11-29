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
4. **Docker:** Buildx build with GHA cache. Images are pushed to GHCR on `main` and `v*` tags, followed by a report-only Trivy scan.

## Testing

`php artisan test` runs 85 tests. All upstream HTTP is faked with `Http::fake` and `Http::preventStrayRequests`. The suite covers:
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
