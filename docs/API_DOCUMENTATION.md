# PORTIVA — REST API Documentation

Base URL: `http://127.0.0.1:8000/api`
Authentication: **Laravel Sanctum** (`Authorization: Bearer <token>`)
Content-Type / Accept: `application/json`

## Standard Response Envelope

Success (`200` / `201`):
```json
{
  "success": true,
  "message": "Optional status message",
  "data": {}
}
```

Paginated List (`200`):
```json
{
  "success": true,
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 10
  }
}
```

Error (`401`, `403`, `404`, `422`, `500`):
```json
{
  "success": false,
  "message": "Error summary",
  "errors": {}
}
```

---

## Authentication Endpoints

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Public | Register a new Customer account (always assigns `customer` role). Returns `201`. |
| `POST` | `/api/login` | Public | Authenticate email/password and issue Sanctum Bearer token. Returns `200` or `401`. |
| `POST` | `/api/logout` | Sanctum | Revoke current access token. Returns `200`. |
| `GET` | `/api/user` | Sanctum | Retrieve authenticated user profile & role. Returns `200`. |

## Shipment Endpoints

| Method | Endpoint | Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments` | All (Customer scoped to own) | Paginated, searchable (`search`), filterable (`status`, `carrier_id`, `origin_location_id`, `destination_location_id`, `delay_status`, `date_from`, `date_to`), sortable (`sort_by`, `sort_dir`). |
| `POST` | `/api/shipments` | Admin, Operator | Create shipment + items + initial `CREATED` event. Returns `201`. |
| `GET` | `/api/shipments/{id}` | All (Customer scoped by policy) | Retrieve shipment details, items, tracking timeline, and exceptions. |
| `PUT/PATCH` | `/api/shipments/{id}` | Admin, Operator | Update shipment metadata, ETA, or validated status transition. |
| `DELETE` | `/api/shipments/{id}` | Admin, Operator | Soft-delete/archive shipment. |
| `POST` | `/api/shipments/{id}/transition` | Admin, Operator | Explicitly advance shipment status (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`). |
| `GET` | `/api/shipments/{id}/tracking` | All (Customer scoped by policy) | Chronological tracking timeline for shipment. |
| `POST` | `/api/shipments/{id}/tracking` | Admin, Operator | Append chronological tracking event (`201`). |

## Carrier & Location Endpoints

| Method | Endpoint | Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/carriers` | Admin, Operator | Paginated carrier directory. |
| `POST` | `/api/carriers` | Admin | Create carrier (`201`). |
| `GET` | `/api/locations` | Admin, Operator | Paginated location directory. |
| `POST` | `/api/locations` | Admin | Create location with optional `auto_geocode: true` (`201`). |

## Exception & Dashboard Endpoints

| Method | Endpoint | Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments/{id}/exceptions` | All (Customer scoped by policy) | List exceptions for a shipment. |
| `POST` | `/api/shipments/{id}/exceptions` | Admin, Operator | Report exception & trigger timeline alert (`201`). |
| `PATCH` | `/api/exceptions/{id}` | Admin, Operator | Update exception status (`OPEN`, `INVESTIGATING`, `RESOLVED`), assignee, or resolution notes. |
| `GET` | `/api/dashboard/summary` | All | Role-scoped real database KPI summary and chart datasets. |
