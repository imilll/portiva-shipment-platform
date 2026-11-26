# PORTIVA — System Architecture

PORTIVA follows a strict layered architecture separating HTTP transport, validation, authorization, business domain services, persistence, and external HTTP integrations.

```mermaid
flowchart TD
    Browser["Browser / API Client (Blade + Tailwind + Leaflet + Chart.js / Postman)"]
    Routes["Routes + Middleware (Session Auth, Sanctum Bearer, Role Middleware)"]
    Requests["Form Requests + Policies (Validation & RBAC Ownership Enforcement)"]
    Controllers["Thin Web & API Controllers"]
    Services["Business Service Layer"]
    Models["Eloquent ORM Models"]
    DB[("MySQL 8+ / MariaDB")]
    ExtGeo["Nominatim Geocoding API (Laravel HTTP Client)"]
    ExtWeather["Open-Meteo Weather API (Laravel HTTP Client)"]

    Browser --> Routes
    Routes --> Requests
    Requests --> Controllers
    Controllers --> Services
    Services --> Models
    Models --> DB
    Services --> ExtGeo
    Services --> ExtWeather
```

## Service Layer Responsibilities

| Service | Responsibility |
| :--- | :--- |
| `ShipmentService` | Transactional shipment CRUD, cargo items sync, sequential status transition validation (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`), terminal lock enforcement. |
| `TrackingService` | Append-only historical tracking event creation, strict chronological timestamp verification, current location synchronization, optional checkpoint weather snapshot. |
| `EtaService` | Deterministic delay calculation comparing `estimated_arrival` vs `expected_arrival` against configurable `DelaySetting` thresholds, saving JSON threshold snapshots. |
| `ExceptionService` | Reporting exceptions (`OPEN`, `INVESTIGATING`, `RESOLVED`), linking timeline exception events, recalculating revised ETA, notifying stakeholders. |
| `ShipmentFilterService` | Unified server-side search (shipment/reference number), multi-facet filtering, allowlisted sorting, and customer ownership scoping for both Web and API. |
| `DashboardService` | Real-time aggregated KPI queries and Chart.js datasets scoped by role (`admin`, `operator`, `customer`). |
| `GeocodingService` | External address-to-coordinate lookup via Laravel HTTP Client with timeout/error handling and local `locations` fallback. |
| `WeatherService` | External observational weather lookup at checkpoint coordinates with caching, timeout/error handling, and graceful fallback. |
| `NotificationService` | Persists targeted in-app alerts to `notifications`. |
| `AuditLogService` | Records immutable actor, action, entity, before/after JSON diffs, IP, and User-Agent to `audit_logs`. |
