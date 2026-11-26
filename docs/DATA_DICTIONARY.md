# PORTIVA — Database Data Dictionary

All tables use `utf8mb4_unicode_ci` encoding with explicit foreign keys, unique constraints, and performance indexes.

## 1. `users`
Stores authentication accounts, roles, and organization metadata.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto-increment | Unique user identifier |
| `name` | `varchar(255)` | NOT NULL | Full name |
| `email` | `varchar(255)` | UNIQUE, NOT NULL | Login email address |
| `email_verified_at` | `timestamp` | NULL | Verification timestamp |
| `password` | `varchar(255)` | NOT NULL | Bcrypt-hashed password |
| `role` | `varchar(32)` | INDEX, DEFAULT `'customer'` | `admin`, `operator`, or `customer` |
| `company_name` | `varchar(255)` | NULL | Organization name |
| `phone` | `varchar(40)` | NULL | Contact phone |
| `is_active` | `boolean` | INDEX, DEFAULT `1` | Account active status |
| `remember_token` | `varchar(100)` | NULL | Session remember token |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 2. `carriers`
Contracted logistics service providers.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Carrier identifier |
| `name` | `varchar(255)` | NOT NULL | Carrier legal/brand name |
| `code` | `varchar(32)` | UNIQUE, NOT NULL | Short carrier code (e.g. `MAERSK`) |
| `service_type` | `varchar(32)` | INDEX | `OCEAN`, `AIR`, `ROAD`, `MULTIMODAL` |
| `contact_email` | `varchar(255)` | NULL | Operations contact email |
| `contact_phone` | `varchar(40)` | NULL | Operations phone |
| `website` | `varchar(255)` | NULL | Carrier portal URL |
| `is_active` | `boolean` | INDEX, DEFAULT `1` | Active flag |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 3. `locations`
Origin, destination, and transit hub coordinates.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Location identifier |
| `name` | `varchar(255)` | NOT NULL | Facility/port/airport name |
| `code` | `varchar(32)` | UNIQUE, NOT NULL | UN/LOCODE or hub code (e.g. `IDJKT`) |
| `type` | `varchar(32)` | INDEX | `PORT`, `AIRPORT`, `WAREHOUSE`, `HUB`, `CITY` |
| `address` | `varchar(255)` | NULL | Street address |
| `city` | `varchar(120)` | INDEX, NOT NULL | City name |
| `country` | `varchar(120)` | INDEX, NOT NULL | Country name |
| `latitude` | `decimal(10,7)` | NULL | WGS84 latitude |
| `longitude` | `decimal(10,7)` | NULL | WGS84 longitude |
| `timezone` | `varchar(64)` | NULL | IANA timezone |
| `is_active` | `boolean` | INDEX, DEFAULT `1` | Active flag |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 4. `shipments`
Core freight records, schedule targets, lifecycle state, and delay calculation results.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Shipment identifier |
| `shipment_number` | `varchar(50)` | UNIQUE, NOT NULL | Tracking identifier (`PTV-2026-XXXX`) |
| `reference_number` | `varchar(80)` | INDEX, NULL | Customer PO/reference number |
| `customer_id` | `bigint unsigned` | FK -> `users.id` (RESTRICT) | Owning customer |
| `carrier_id` | `bigint unsigned` | FK -> `carriers.id` (RESTRICT) | Assigned carrier |
| `origin_location_id` | `bigint unsigned` | FK -> `locations.id` (RESTRICT) | Origin terminal |
| `destination_location_id` | `bigint unsigned` | FK -> `locations.id` (RESTRICT) | Destination terminal |
| `current_location_id` | `bigint unsigned` | FK -> `locations.id` (SET NULL) | Latest known checkpoint location |
| `created_by` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Operator/Admin who created record |
| `cargo_type` | `varchar(100)` | INDEX, NOT NULL | Freight classification |
| `total_weight` | `decimal(12,2)` | DEFAULT `0` | Gross weight in kg |
| `total_volume` | `decimal(12,3)` | DEFAULT `0` | Gross volume in m³ |
| `expected_departure` | `datetime` | INDEX, NOT NULL | Planned departure |
| `expected_arrival` | `datetime` | INDEX, NOT NULL | SLA expected arrival |
| `estimated_arrival` | `datetime` | INDEX, NULL | Current ETA |
| `actual_departure` | `datetime` | NULL | Recorded departure timestamp |
| `actual_arrival` | `datetime` | NULL | Recorded delivery timestamp |
| `status` | `varchar(32)` | INDEX | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED` |
| `is_delayed` | `boolean` | INDEX, DEFAULT `0` | Deterministic delay flag |
| `delay_minutes` | `int` | DEFAULT `0` | Delay duration in minutes |
| `delay_severity` | `varchar(20)` | INDEX, DEFAULT `'NONE'` | `NONE`, `LOW`, `MEDIUM`, `HIGH` |
| `delay_reason` | `text` | NULL | Human-readable delay explanation |
| `delay_threshold_snapshot` | `json` | NULL | Threshold parameters used in calculation |
| `description` | `text` | NULL | Shipment remarks |
| `deleted_at` | `timestamp` | NULL | Soft delete timestamp |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 5. `shipment_items`
Relationally separated cargo line items belonging to a shipment.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Item identifier |
| `shipment_id` | `bigint unsigned` | FK -> `shipments.id` (CASCADE) | Parent shipment |
| `sku` | `varchar(64)` | INDEX, NULL | Item SKU |
| `name` | `varchar(255)` | NOT NULL | Cargo item description |
| `quantity` | `int unsigned` | DEFAULT `1` | Unit count |
| `unit` | `varchar(32)` | DEFAULT `'PCS'` | Packaging unit (`PALLETS`, `CRATES`, etc.) |
| `weight` | `decimal(10,2)` | DEFAULT `0` | Line weight (kg) |
| `volume` | `decimal(10,3)` | DEFAULT `0` | Line volume (m³) |
| `hs_code` | `varchar(32)` | NULL | Harmonized Tariff code |
| `is_hazardous` | `boolean` | DEFAULT `0` | Dangerous goods indicator |
| `notes` | `text` | NULL | Item remarks |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 6. `tracking_events`
Append-only chronological history of shipment checkpoints and status events.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Event identifier |
| `shipment_id` | `bigint unsigned` | FK -> `shipments.id` (CASCADE) | Parent shipment |
| `location_id` | `bigint unsigned` | FK -> `locations.id` (SET NULL) | Optional linked hub |
| `created_by` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Recording user |
| `event_type` | `varchar(40)` | INDEX | `STATUS_UPDATE`, `CHECKPOINT`, `DEPARTURE`, `CUSTOMS`, `ARRIVAL`, `EXCEPTION` |
| `shipment_status` | `varchar(32)` | INDEX, NULL | Lifecycle status at event time |
| `event_timestamp` | `datetime` | INDEX, NOT NULL | Chronological event timestamp |
| `location_name` | `varchar(255)` | NOT NULL | Checkpoint label |
| `latitude` | `decimal(10,7)` | NULL | Event latitude |
| `longitude` | `decimal(10,7)` | NULL | Event longitude |
| `description` | `text` | NOT NULL | Event detail |
| `is_exception` | `boolean` | INDEX, DEFAULT `0` | Highlights exception events on timeline |
| `weather_snapshot` | `json` | NULL | Observational weather metadata at checkpoint |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 7. `shipment_exceptions`
Operational disruptions linked to shipments.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Exception identifier |
| `shipment_id` | `bigint unsigned` | FK -> `shipments.id` (CASCADE) | Affected shipment |
| `tracking_event_id` | `bigint unsigned` | FK -> `tracking_events.id` (SET NULL) | Linked timeline event |
| `reported_by` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Reporting user |
| `assigned_to` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Responsible operator |
| `resolved_by` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Resolving user |
| `exception_type` | `varchar(40)` | INDEX | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| `severity` | `varchar(20)` | INDEX | `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` |
| `status` | `varchar(20)` | INDEX | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `description` | `text` | NOT NULL | Disruption description |
| `resolution_notes` | `text` | NULL | Resolution summary |
| `detected_at` | `datetime` | INDEX, NOT NULL | Detection timestamp |
| `resolved_at` | `datetime` | NULL | Resolution timestamp |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 8. `notifications`
Database-persisted in-app user notifications.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Notification identifier |
| `user_id` | `bigint unsigned` | FK -> `users.id` (CASCADE) | Recipient user |
| `shipment_id` | `bigint unsigned` | FK -> `shipments.id` (CASCADE) | Related shipment |
| `type` | `varchar(50)` | INDEX | Event category |
| `severity` | `varchar(20)` | DEFAULT `'INFO'` | `INFO`, `WARNING`, `CRITICAL`, `SUCCESS` |
| `title` | `varchar(255)` | NOT NULL | Short alert title |
| `message` | `text` | NOT NULL | Alert body |
| `action_url` | `varchar(255)` | NULL | Target URL |
| `is_read` | `boolean` | INDEX, DEFAULT `0` | Read flag |
| `read_at` | `datetime` | NULL | Read timestamp |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 9. `audit_logs`
Immutable trail of operational and administrative actions.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Audit log identifier |
| `user_id` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Actor user |
| `action` | `varchar(64)` | INDEX | Action name (e.g. `STATUS_TRANSITION`) |
| `entity_type` | `varchar(64)` | INDEX | Model/entity name |
| `entity_id` | `bigint unsigned` | INDEX, NULL | Target primary key |
| `entity_label` | `varchar(120)` | NULL | Human-readable label |
| `old_values` | `json` | NULL | State before change |
| `new_values` | `json` | NULL | State after change |
| `ip_address` | `varchar(45)` | NULL | Request IP |
| `user_agent` | `text` | NULL | Client User-Agent |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |

## 10. `delay_settings`
Administrator-configurable delay threshold parameters.

| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Setting identifier |
| `grace_minutes` | `int unsigned` | DEFAULT `0` | Grace window before delay triggers |
| `low_max_hours` | `decimal(6,2)` | DEFAULT `6.00` | Max hours for `LOW` severity |
| `medium_max_hours` | `decimal(6,2)` | DEFAULT `24.00` | Max hours for `MEDIUM` severity (above = `HIGH`) |
| `auto_flag_delay` | `boolean` | DEFAULT `1` | Enable automatic delay notifications |
| `default_timezone` | `varchar(64)` | DEFAULT `'UTC'` | System default timezone |
| `updated_by` | `bigint unsigned` | FK -> `users.id` (SET NULL) | Last updating admin |
| `created_at`, `updated_at` | `timestamp` | NULL | Record timestamps |
