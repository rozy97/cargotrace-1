# CargoTrace — System Architecture & Database ERD

## 1. Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    users ||--o{ shipments : "owns (customer_id)"
    carriers ||--o{ shipments : "transports (carrier_id)"
    locations ||--o{ shipments : "origin (origin_location_id)"
    locations ||--o{ shipments : "destination (destination_location_id)"
    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "logs"
    locations ||--o{ tracking_events : "checkpoint (nullable)"
    users ||--o{ tracking_events : "created_by"
    shipments ||--o{ shipment_exceptions : "experiences"
    users ||--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ notifications : "receives"
    shipments ||--o{ notifications : "triggers (nullable)"
    users ||--o{ audit_logs : "performs (nullable)"

    users {
        bigint id PK
        string name
        string email UK
        string role
        string company_name
        string phone
    }
    carriers {
        bigint id PK
        string name
        string code UK
        string mode
        string contact_email
        boolean is_active
    }
    locations {
        bigint id PK
        string name
        string code UK
        string type
        string city
        string country
        decimal latitude
        decimal longitude
    }
    shipments {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string current_status
        boolean is_delayed
        decimal delay_hours
        string delay_severity
    }
    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string sku
        integer quantity
        decimal weight_kg
        decimal volume_cbm
    }
    tracking_events {
        bigint id PK
        bigint shipment_id FK
        string status
        bigint location_id FK
        string location_name
        datetime occurred_at
        bigint created_by FK
    }
    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        string type
        string severity
        string status
        datetime detected_at
        datetime resolved_at
    }
    notifications {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        datetime read_at
    }
    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
    }
    system_settings {
        bigint id PK
        string key UK
        text value
    }
```

---

## 2. Cardinality & Design Decisions

1. **`users (1) -> (N) shipments`**: One customer can have many shipments (`hasMany`), while each shipment belongs to one customer (`belongsTo`). Indexed on `(customer_id, current_status)` for fast customer-scoped queries.
2. **`shipments (1) -> (N) tracking_events` (Append-Only)**: A shipment accumulates many historical checkpoints over time. We never overwrite `tracking_events` on status changes so the full audit trail and map route polyline remain intact.
3. **`shipments (1) -> (N) shipment_items` (Cascade Delete)**: Line items have no lifecycle outside their parent shipment, so `cascadeOnDelete()` keeps the database clean.
4. **`shipments (1) -> (N) shipment_exceptions`**: Multiple exceptions (e.g., customs hold + weather delay) can occur on a single shipment, each with independent `OPEN -> INVESTIGATING -> RESOLVED` tracking.
5. **`audit_logs` (Polymorphic Reference)**: Uses `auditable_type` and `auditable_id` with `old_values` / `new_values` JSON columns so any critical mutation (`SHIPMENT_CREATED`, `ADMIN_STATUS_OVERRIDE`, `CONFIG_UPDATED`, `EXCEPTION_RESOLVED`) is captured uniformly.
6. **`system_settings`**: Key-value configuration table allowing live updates to `delay_threshold_hours` and severity bands without code deploys.

---

## 3. Data Dictionary Summary

| Table | Key Columns & Constraints | Purpose |
| :--- | :--- | :--- |
| `users` | `email` (unique), `role` (indexed: `admin`, `operator`, `customer`) | Authentication and RBAC actors |
| `carriers` | `code` (unique), `mode` (`SEA`, `AIR`, `LAND`, `MULTIMODAL`), `is_active` | Logistics carrier master data |
| `locations` | `code` (unique), `type` (`PORT`, `AIRPORT`, `HUB`, `WAREHOUSE`), `latitude`, `longitude` | Ports, airports, hubs, and warehouses |
| `shipments` | `shipment_number` (unique), `customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id`, `current_status`, `is_delayed`, `delay_hours`, `delay_severity` | Core shipment header, SLA dates, and delay state |
| `shipment_items` | `shipment_id` (FK cascade), `sku` (indexed), `quantity`, `weight_kg`, `volume_cbm` | Itemized cargo manifest per shipment |
| `tracking_events` | `shipment_id` (FK cascade), `status`, `occurred_at`, `created_by` (FK users) | Append-only historical timeline checkpoints |
| `shipment_exceptions` | `shipment_id` (FK cascade), `type`, `severity`, `status`, `detected_at`, `resolved_at` | Disruption tracking and resolution workflow |
| `notifications` | `user_id` (FK cascade), `shipment_id` (FK nullOnDelete), `type`, `read_at` | In-app customer alerts |
| `audit_logs` | `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values` (JSON), `new_values` (JSON) | Immutable compliance & override trail |
| `system_settings` | `key` (unique), `value`, `description` | Configurable delay thresholds & group KPI target |

---

## 4. Service Layer Flow

All business rules live in `app/Services/` rather than Controllers:
- **`ShipmentService`**: Wraps creation, updates, state machine transitions, and Admin overrides in `DB::transaction()`.
- **`TrackingService`**: Enforces chronological `occurred_at` ordering and delegates status advancement to `ShipmentService`.
- **`EtaService`**: Deterministically evaluates `estimated_arrival_at > expected_arrival_at` against `system_settings`.
- **`ExceptionService`**: Logs exceptions, appends an `EXCEPTION_LOGGED` timeline event, and notifies customers.
- **`ExternalApiService`**: Wraps Open-Meteo and Nominatim HTTP calls with `Http::timeout(5)` and safe fallbacks.
- **`AuditLogService`**: Persists structured audit records with actor and IP metadata.
