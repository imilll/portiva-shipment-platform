# PORTIVA — Entity Relationship Diagram (ERD)

This ERD reflects the exact relational schema implemented in `database/migrations/`.

```mermaid
erDiagram
    users ||--o{ shipments : "owns as customer (customer_id)"
    users ||--o{ shipments : "creates (created_by)"
    users ||--o{ tracking_events : "records (created_by)"
    users ||--o{ shipment_exceptions : "reports/assigned/resolves"
    users ||--o{ notifications : "receives (user_id)"
    users ||--o{ audit_logs : "performs (user_id)"
    users ||--o{ delay_settings : "updates (updated_by)"

    carriers ||--o{ shipments : "transports (carrier_id)"

    locations ||--o{ shipments : "origin (origin_location_id)"
    locations ||--o{ shipments : "destination (destination_location_id)"
    locations ||--o{ shipments : "current (current_location_id)"
    locations ||--o{ tracking_events : "checkpoint (location_id)"

    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "has history"
    shipments ||--o{ shipment_exceptions : "experiences"
    shipments ||--o{ notifications : "triggers"

    tracking_events ||--o| shipment_exceptions : "linked event"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role
        string company_name
        string phone
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    carriers {
        bigint id PK
        string name
        string code UK
        string service_type
        string contact_email
        string contact_phone
        string website
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    locations {
        bigint id PK
        string name
        string code UK
        string type
        string address
        string city
        string country
        decimal latitude
        decimal longitude
        string timezone
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    shipments {
        bigint id PK
        string shipment_number UK
        string reference_number
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        bigint current_location_id FK
        bigint created_by FK
        string cargo_type
        decimal total_weight
        decimal total_volume
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_departure
        datetime actual_arrival
        string status
        boolean is_delayed
        int delay_minutes
        string delay_severity
        text delay_reason
        json delay_threshold_snapshot
        text description
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string sku
        string name
        int quantity
        string unit
        decimal weight
        decimal volume
        string hs_code
        boolean is_hazardous
        text notes
        timestamp created_at
        timestamp updated_at
    }

    tracking_events {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        bigint created_by FK
        string event_type
        string shipment_status
        datetime event_timestamp
        string location_name
        decimal latitude
        decimal longitude
        text description
        boolean is_exception
        json weather_snapshot
        timestamp created_at
        timestamp updated_at
    }

    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        bigint tracking_event_id FK
        bigint reported_by FK
        bigint assigned_to FK
        bigint resolved_by FK
        string exception_type
        string severity
        string status
        text description
        text resolution_notes
        datetime detected_at
        datetime resolved_at
        timestamp created_at
        timestamp updated_at
    }

    notifications {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        string severity
        string title
        text message
        string action_url
        boolean is_read
        datetime read_at
        timestamp created_at
        timestamp updated_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        string entity_label
        json old_values
        json new_values
        string ip_address
        text user_agent
        timestamp created_at
        timestamp updated_at
    }

    delay_settings {
        bigint id PK
        int grace_minutes
        decimal low_max_hours
        decimal medium_max_hours
        boolean auto_flag_delay
        string default_timezone
        bigint updated_by FK
        timestamp created_at
        timestamp updated_at
    }
```
