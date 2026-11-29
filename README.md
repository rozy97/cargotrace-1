# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a full-stack **Logistics Control Tower** web application and REST API built with **Laravel 13**, **MySQL 8+**, **Tailwind CSS**, **Leaflet.js**, and **Chart.js**. It provides end-to-end shipment lifecycle management, append-only historical tracking timelines, deterministic ETA & delay detection, exception management, role-based access control (RBAC), and live external weather/geocoding integrations.

---

## Key Features

- **Strict Shipment Lifecycle State Machine**: Enforces sequential transitions (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`), rejects skip/backward transitions with `422`, locks terminal `DELIVERED` status, and provides an audited **Admin Special Override**.
- **Append-Only Tracking Timeline**: Historical tracking events (`tracking_events`) are immutable and chronologically validated (`occurred_at` cannot precede the latest recorded event).
- **Deterministic ETA & Delay Engine (`EtaService`)**: Compares `estimated_arrival_at` against `expected_arrival_at` using configurable thresholds stored in `system_settings` (`LOW`: >0–6h, `MEDIUM`: >6–24h, `HIGH`: >24h) and generates transparent `delay_reason` explanations.
- **Exception Management & In-App Notifications**: Tracks `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE` across `OPEN`, `INVESTIGATING`, and `RESOLVED` states with automated customer alerts.
- **Interactive Corridor Map & External APIs**:
  - **Leaflet.js + OpenStreetMap**: Plots Origin, Destination, and intermediate tracking checkpoints connected by route polylines.
  - **Open-Meteo Weather API**: Displays live operational weather context (temperature, wind speed, condition) with graceful fallback when unavailable.
  - **Nominatim OpenStreetMap Geocoding**: Auto-fills latitude/longitude coordinates when adding new ports or hubs.
- **Role-Based Access Control (RBAC)**: Server-side enforcement via `ShipmentPolicy` and `role` middleware for `admin`, `operator`, and `customer` (customers are strictly scoped to their own shipments).
- **Sanctum REST API**: Consistent JSON responses (`success`, `message`, `data`, `meta`) with token authentication and Postman collection.

---

## System Architecture

```text
Browser / API Client
  └── Routes + Middleware (auth, auth:sanctum, role)
        └── FormRequest Validation
              └── Thin Controller (Web / Api)
                    └── Service Layer (DB::transaction)
                          ├── ShipmentService
                          ├── TrackingService
                          ├── EtaService
                          ├── ExceptionService
                          ├── ExternalApiService
                          ├── AuditLogService
                          └── DashboardService
                                └── Eloquent Models -> MySQL 8+ / SQLite
```

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for the full ERD diagram and cardinality rationale.

---

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 13, Laravel Sanctum, Laravel HTTP Client
- **Database**: MySQL 8+ (SQLite supported for local/in-memory testing)
- **Frontend**: Blade Templates, Tailwind CSS, Vanilla JavaScript + Fetch API, Chart.js, Leaflet.js + OpenStreetMap
- **Testing**: PHPUnit 12

---

## Installation & Seeding Guide

1. **Clone the repository and install dependencies**:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Configure `.env`**:
   Update `DB_CONNECTION=mysql`, `DB_DATABASE=cargotrace`, `DB_USERNAME`, and `DB_PASSWORD` for MySQL 8+ (or leave `DB_CONNECTION=sqlite` for instant local evaluation). External API URLs (`OPEN_METEO_BASE_URL`, `NOMINATIM_BASE_URL`, `NOMINATIM_USER_AGENT`) are preconfigured in `.env.example`.

3. **Run Migrations & Seed Demo Data**:
   ```bash
   php artisan migrate:fresh --seed
   ```

4. **Start the Development Server**:
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Demo Accounts

All seeded demo accounts use the password: `password`

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| **Admin** | `admin@cargotrace.test` | Full access, carriers, locations, delay thresholds, audit logs, status override |
| **Operator** | `operator@cargotrace.test` | Create/edit shipments, record tracking events, manage & resolve exceptions |
| **Customer 1** | `customer@cargotrace.test` | View own shipments, map, timeline, weather context, and notifications |
| **Customer 2** | `customer2@cargotrace.test` | Isolated second customer account for authorization verification |

---

## Running Automated Tests

The test suite uses an isolated SQLite `:memory:` database configured in `phpunit.xml`:

```bash
php artisan test
```

Covered test suites in `tests/Feature/`:
- `AuthTest`: Valid/invalid login (`200`/`401`), registration (`201`), unauthenticated guard (`401`).
- `ShipmentAuthorizationTest`: Cross-customer isolation (`403` on Web & API), role permissions.
- `ShipmentLifecycleTest`: Sequential transitions, `422` on skip/backward/locked terminal state, Admin override + audit log.
- `TrackingAndEtaTest`: Chronological timestamp validation (`422`), deterministic ETA delay bands, graceful external API fallback.

---

## REST API Summary

Import [docs/CargoTrace.postman_collection.json](docs/CargoTrace.postman_collection.json) into Postman.

- **Auth**: `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`
- **Shipments**: `GET /api/shipments`, `POST /api/shipments`, `GET /api/shipments/{id}`, `PUT/PATCH /api/shipments/{id}`, `DELETE /api/shipments/{id}`, `POST /api/shipments/{id}/override-status`
- **Tracking**: `GET /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/tracking`
- **Exceptions**: `GET /api/shipments/{id}/exceptions`, `POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}`
- **Master Data**: `GET/POST /api/carriers`, `GET/POST /api/locations`

---

## Known Limitations & Future Work

- **Synthetic Tracking & External APIs**: In accordance with the project scope, CargoTrace does not connect to live port EDI/AIS transponders or paid carrier webhooks; tracking events are recorded by logistics operators or via the REST API.
- **Weather Context Disclaimer**: Open-Meteo weather data is displayed strictly as live operational context and is not used as an automated delay prediction model.
- **Future Work**:
  - Queued email/webhook notifications for delay & exception alerts.
  - Docker + GitHub Actions CI/CD pipeline for automated deployment.
  - Multi-leg route optimization and automated carrier webhook ingestion.

---

## Attribution

- **Map Tiles & Geocoding**: [OpenStreetMap](https://www.openstreetmap.org/copyright) & [Nominatim](https://nominatim.org/)
- **Map Library**: [Leaflet.js](https://leafletjs.com/)
- **Charts**: [Chart.js](https://www.chartjs.org/)
- **Weather Context**: [Open-Meteo API](https://open-meteo.com/)
- **Typography**: Plus Jakarta Sans & JetBrains Mono via Google Fonts
