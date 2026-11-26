# PORTIVA — Shipment Intelligence & Visibility Platform

**PORTIVA** is an enterprise-grade logistics management, shipment tracking, delay intelligence, and exception visibility web platform built with **Laravel 12**, **MySQL / MariaDB**, **Tailwind CSS**, **Chart.js**, **Leaflet.js (OpenStreetMap)**, and **Laravel Sanctum**.

---

## Problem Statement

Modern multi-carrier freight operations often suffer from fragmented shipment status updates, lack of deterministic ETA variance visibility, manual spreadsheet-based exception tracking, and inconsistent role-based access for internal operators and external customers. PORTIVA centralizes the entire shipment lifecycle into a unified control tower with validated state transitions, immutable chronological tracking logs, configurable delay severity thresholds, interactive geospatial visualization, and a Sanctum-secured REST API.

---

## Core Features

- **Role-Based Access Control (RBAC)**:
  - **Administrator**: Full governance over users/roles, carriers, locations/ports, global delay threshold rules, audit logs, and operational analytics.
  - **Logistics Operator**: Shipment creation & editing, sequential lifecycle status transitions, chronological tracking event logging, and exception reporting/resolution.
  - **Customer**: Scoped visibility restricted strictly to their own shipments, ETA variance, interactive route maps, timelines, and notifications.
  - Public registration automatically assigns the `customer` role only.
- **Validated 5-Stage Shipment Lifecycle**:
  - `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`
  - Strict backend transition enforcement; `DELIVERED` is a terminal locked state.
- **Historical Chronological Tracking Timeline**:
  - Immutable `tracking_events` records preserving full journey history, coordinates, event types, and visual state distinction.
- **Deterministic ETA & Delay Engine (`EtaService`)**:
  - Compares `estimated_arrival` against `expected_arrival` using admin-configurable `grace_minutes`, `low_max_hours`, and `medium_max_hours`, persisting a JSON threshold snapshot per shipment.
- **Exception Management**:
  - Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE` across `OPEN`, `INVESTIGATING`, and `RESOLVED` workflows.
- **Interactive Geospatial Map**:
  - Powered by **Leaflet.js** and **OpenStreetMap** tiles with real database/geocoded coordinates, custom origin/current/exception/destination markers, route polylines, and contextual popups.
- **External API Integrations**:
  - **Geocoding (`GeocodingService`)**: OpenStreetMap Nominatim lookup with timeout/HTTP error handling and local database coordinate fallback.
  - **Weather (`WeatherService`)**: Open-Meteo observational checkpoint weather conditions with timeout/HTTP error handling and graceful fallback.
- **Role-Specific Dashboards & Chart.js Analytics**:
  - Real database queries driving KPI metrics and status/carrier distribution charts.
- **Server-Side Search, Multi-Criteria Filtering, Sorting & Pagination**:
  - Filter by shipment number, reference number, status, carrier, origin, destination, departure date range, and delay status.
- **In-App Notifications & Immutable Audit Logs**:
  - Automated notifications for shipment creation, transitions, delays, and exceptions; full audit trail filterable by actor, action, entity, and date.
- **Sanctum REST API & Postman Collection**:
  - Complete JSON endpoints under `/api/*` with consistent HTTP codes (`200`, `201`, `401`, `403`, `404`, `422`).

---

## Technology Stack

| Layer | Technology |
| :--- | :--- |
| Backend | PHP 8.2+ (tested on PHP 8.2.12), Laravel 12, Laravel Sanctum |
| Database | MySQL 8+ / MariaDB 10.4+, Eloquent ORM, Migrations, Seeders, Factories |
| Frontend | Laravel Blade, Tailwind CSS v4, Vanilla JavaScript, Fetch API, Chart.js |
| Mapping | Leaflet.js + OpenStreetMap Tiles |
| External APIs | OpenStreetMap Nominatim (Geocoding), Open-Meteo (Weather) |
| Testing | PHPUnit 11 |

---

## Installation & Setup

### 1. Clone Repository & Install Dependencies
```bash
git clone <your-repository-url> portiva
cd portiva
composer install
npm install
```

### 2. Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Configure `.env` with your MySQL/MariaDB credentials:
```env
APP_NAME=PORTIVA
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portiva
DB_USERNAME=root
DB_PASSWORD=

GEOCODING_PROVIDER=nominatim
GEOCODING_BASE_URL=https://nominatim.openstreetmap.org
GEOCODING_USER_AGENT="PORTIVA-Shipment-Platform/1.0"
WEATHER_PROVIDER=open_meteo
WEATHER_BASE_URL=https://api.open-meteo.com/v1
EXTERNAL_API_TIMEOUT=6
```

### 3. Database Migration & Realistic Seeding
```bash
php artisan migrate:fresh --seed
```

### 4. Build Frontend Assets & Serve
```bash
npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000` (Public Tracking Page) or `http://127.0.0.1:8000/login`.

---

## Seeded Demo Credentials

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@portiva.io` | `Admin123!` |
| **Logistics Operator** | `operator@portiva.io` | `Operator123!` |
| **Customer 1** (Nusantara Precision Electronics) | `customer1@portiva.io` | `Customer123!` |
| **Customer 2** (Nordic MedTech Supply) | `customer2@portiva.io` | `Customer123!` |
| **Customer 3** (Kansai Automotive Components) | `customer3@portiva.io` | `Customer123!` |

Sample seeded shipment numbers for testing: `PTV-2026-1001` through `PTV-2026-1010`.

---

## Running Automated Tests

PORTIVA includes unit and feature tests covering ETA delay math, external service fallbacks, authentication, RBAC policies, customer ownership restrictions, shipment lifecycle validation, chronological tracking rules, exception resolution, search/filtering, and REST API endpoints.

```bash
php artisan test
```

Test suites:
- `tests/Unit/EtaServiceTest.php`
- `tests/Unit/ExternalIntegrationTest.php`
- `tests/Feature/AuthenticationAndAuthorizationTest.php`
- `tests/Feature/ShipmentLifecycleAndTrackingTest.php`
- `tests/Feature/ApiEndpointsTest.php`

---

## Documentation & Deliverables

- [Entity Relationship Diagram (ERD)](docs/ERD.md)
- [Database Data Dictionary](docs/DATA_DICTIONARY.md)
- [System Architecture](docs/ARCHITECTURE.md)
- [REST API Documentation](docs/API_DOCUMENTATION.md)
- [Postman Collection v2.1](docs/PORTIVA.postman_collection.json)
- [Cloud / VPS Deployment Guide](docs/DEPLOYMENT.md)

---

## Known Limitations & Future Improvements

- **Environment PHP Version Note**: This project runs on Laravel 12 (compatible with PHP 8.2+ and PHP 8.3+), built and verified locally on PHP 8.2.12 with MariaDB 10.4.32.
- **External API Rate Limits**: Public OpenStreetMap Nominatim and Open-Meteo endpoints have fair-use rate limits; PORTIVA caches weather lookups for 10 minutes and provides local location-table fallback when external services are unreachable.
- **Future Improvements**: Asynchronous email/webhook notifications via Laravel Queues, PDF Bill of Lading generation, and carrier EDI/AIS vessel feed integrations.

---

## External Libraries & API Attribution

- **Laravel Framework & Laravel Sanctum** (MIT License)
- **Tailwind CSS** (MIT License)
- **Chart.js** (MIT License)
- **Leaflet.js** (BSD-2-Clause License)
- **OpenStreetMap & Nominatim** (`© OpenStreetMap contributors`, ODbL)
- **Open-Meteo Weather Forecast API** (CC BY 4.0)
