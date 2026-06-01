# System Architecture Diagrams

## High-Level System Architecture

```mermaid
graph TB
    subgraph "Client Layer"
        WEB[Web Browser]
        MOBILE[Mobile App]
    end
    
    subgraph "Load Balancing"
        LB[Load Balancer<br/>NGINX]
    end
    
    subgraph "Application Layer"
        API1[API Server 1<br/>Node.js + Express]
        API2[API Server 2<br/>Node.js + Express]
        API3[API Server 3<br/>Node.js + Express]
    end
    
    subgraph "Background Workers"
        EMAIL_WORKER[Email Ingestion<br/>Worker]
        PARSER_WORKER[Email Parser<br/>Worker]
        NOTIF_WORKER[Notification<br/>Worker]
    end
    
    subgraph "Data Layer"
        REDIS[(Redis Cache<br/>Session & Queue)]
        POSTGRES[(PostgreSQL<br/>Primary + Replicas)]
        S3[(S3 Storage<br/>Attachments)]
    end
    
    subgraph "External Services"
        EMAIL_SERVER[Email Server<br/>IMAP/POP3]
        SMTP[SMTP Server<br/>Outgoing Email]
    end
    
    WEB --> LB
    MOBILE --> LB
    LB --> API1
    LB --> API2
    LB --> API3
    
    API1 --> REDIS
    API2 --> REDIS
    API3 --> REDIS
    
    API1 --> POSTGRES
    API2 --> POSTGRES
    API3 --> POSTGRES
    
    API1 --> S3
    API2 --> S3
    API3 --> S3
    
    EMAIL_WORKER --> EMAIL_SERVER
    EMAIL_WORKER --> REDIS
    PARSER_WORKER --> REDIS
    PARSER_WORKER --> POSTGRES
    PARSER_WORKER --> S3
    
    NOTIF_WORKER --> REDIS
    NOTIF_WORKER --> SMTP
    NOTIF_WORKER --> API1
```

## Email Processing Flow

```mermaid
sequenceDiagram
    participant ES as Email Server
    participant EW as Email Worker
    participant Q as Message Queue
    participant PW as Parser Worker
    participant DB as Database
    participant NS as Notification Service
    participant USER as User/Agent
    
    ES->>EW: Poll for new emails (every 60s)
    EW->>ES: Fetch unread messages
    ES-->>EW: Return email messages
    EW->>Q: Enqueue email for processing
    
    Q->>PW: Dequeue email
    PW->>PW: Parse email content
    PW->>PW: Extract attachments
    PW->>PW: Check for thread ID
    
    alt New Ticket
        PW->>DB: Create new ticket
        PW->>DB: Store attachments
        PW->>DB: Create audit log
        PW->>NS: Trigger notification
        NS->>USER: Send email confirmation
        NS->>USER: Notify assigned agent
    else Reply to Existing Ticket
        PW->>DB: Add comment to ticket
        PW->>DB: Update ticket timestamp
        PW->>DB: Create audit log
        PW->>NS: Trigger notification
        NS->>USER: Notify assigned agent
    end
```

## Ticket Lifecycle State Machine

```mermaid
stateDiagram-v2
    [*] --> NEW: Email received
    NEW --> ASSIGNED: Agent assigned
    NEW --> IN_PROGRESS: Agent starts work
    ASSIGNED --> IN_PROGRESS: Agent starts work
    IN_PROGRESS --> RESOLVED: Solution provided
    RESOLVED --> CLOSED: Customer confirms
    RESOLVED --> CLOSED: Auto-close after 7 days
    RESOLVED --> IN_PROGRESS: Issue not resolved
    IN_PROGRESS --> ASSIGNED: Reassign to another agent
    
    note right of NEW
        Initial state when
        ticket is created
    end note
    
    note right of RESOLVED
        Awaiting customer
        confirmation
    end note
    
    note right of CLOSED
        Final state
        (archived)
    end note
```

## Database Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ TICKETS : creates
    USERS ||--o{ TICKETS : assigned_to
    USERS ||--o{ TICKET_COMMENTS : writes
    USERS ||--o{ TICKET_HISTORY : performs
    
    TICKETS ||--o{ TICKET_COMMENTS : has
    TICKETS ||--o{ TICKET_HISTORY : tracks
    TICKETS ||--o{ ATTACHMENTS : contains
    
    TICKET_COMMENTS ||--o{ ATTACHMENTS : includes
    
    EMAIL_ACCOUNTS ||--o{ TICKETS : receives
    
    USERS {
        uuid id PK
        string email UK
        string password_hash
        string first_name
        string last_name
        string role
        string department
        boolean is_active
        timestamp created_at
    }
    
    TICKETS {
        uuid id PK
        string ticket_number UK
        string subject
        text description
        string status
        string priority
        string category
        uuid requester_id FK
        uuid assigned_to FK
        string email_message_id
        string email_thread_id
        jsonb metadata
        timestamp created_at
    }
    
    TICKET_COMMENTS {
        uuid id PK
        uuid ticket_id FK
        uuid user_id FK
        string comment_type
        text content
        boolean is_public
        jsonb attachments
        timestamp created_at
    }
    
    TICKET_HISTORY {
        uuid id PK
        uuid ticket_id FK
        uuid user_id FK
        string action
        string field_name
        text old_value
        text new_value
        timestamp created_at
    }
    
    ATTACHMENTS {
        uuid id PK
        uuid ticket_id FK
        uuid comment_id FK
        string filename
        bigint file_size
        string mime_type
        string storage_path
        timestamp created_at
    }
    
    EMAIL_ACCOUNTS {
        uuid id PK
        string email_address UK
        string protocol
        string host
        integer port
        string username
        text password_encrypted
        boolean is_active
        timestamp created_at
    }
```

## User Authentication Flow

```mermaid
sequenceDiagram
    participant C as Client
    participant API as API Server
    participant DB as Database
    participant REDIS as Redis Cache
    
    C->>API: POST /api/v1/auth/login
    Note over C,API: {email, password}
    
    API->>DB: Query user by email
    DB-->>API: Return user data
    
    API->>API: Verify password hash
    
    alt Valid Credentials
        API->>API: Generate JWT tokens
        Note over API: Access Token (15 min)<br/>Refresh Token (7 days)
        API->>REDIS: Store refresh token
        API-->>C: Return tokens + user data
        
        C->>API: Subsequent requests
        Note over C,API: Authorization: Bearer {access_token}
        API->>API: Verify JWT signature
        API->>API: Check expiration
        API-->>C: Return requested data
        
        alt Access Token Expired
            C->>API: POST /api/v1/auth/refresh
            Note over C,API: {refresh_token}
            API->>REDIS: Verify refresh token
            API->>API: Generate new access token
            API-->>C: Return new access token
        end
    else Invalid Credentials
        API-->>C: 401 Unauthorized
    end
```

## Deployment Architecture (Kubernetes)

```mermaid
graph TB
    subgraph "Ingress Layer"
        INGRESS[Ingress Controller<br/>NGINX]
    end
    
    subgraph "Application Pods"
        API_POD1[API Pod 1]
        API_POD2[API Pod 2]
        API_POD3[API Pod 3]
        WORKER_POD1[Email Worker Pod 1]
        WORKER_POD2[Email Worker Pod 2]
        NOTIF_POD[Notification Pod]
    end
    
    subgraph "StatefulSets"
        POSTGRES_PRIMARY[(PostgreSQL<br/>Primary)]
        POSTGRES_REPLICA1[(PostgreSQL<br/>Replica 1)]
        POSTGRES_REPLICA2[(PostgreSQL<br/>Replica 2)]
        REDIS_MASTER[(Redis<br/>Master)]
        REDIS_REPLICA[(Redis<br/>Replica)]
    end
    
    subgraph "External Storage"
        PV1[Persistent Volume 1]
        PV2[Persistent Volume 2]
        S3_BUCKET[(S3 Bucket<br/>Attachments)]
    end
    
    subgraph "Services"
        API_SVC[API Service<br/>LoadBalancer]
        DB_SVC[DB Service<br/>ClusterIP]
        REDIS_SVC[Redis Service<br/>ClusterIP]
    end
    
    INGRESS --> API_SVC
    API_SVC --> API_POD1
    API_SVC --> API_POD2
    API_SVC --> API_POD3
    
    API_POD1 --> DB_SVC
    API_POD2 --> DB_SVC
    API_POD3 --> DB_SVC
    
    API_POD1 --> REDIS_SVC
    API_POD2 --> REDIS_SVC
    API_POD3 --> REDIS_SVC
    
    DB_SVC --> POSTGRES_PRIMARY
    DB_SVC --> POSTGRES_REPLICA1
    DB_SVC --> POSTGRES_REPLICA2
    
    REDIS_SVC --> REDIS_MASTER
    REDIS_SVC --> REDIS_REPLICA
    
    POSTGRES_PRIMARY --> PV1
    REDIS_MASTER --> PV2
    
    API_POD1 --> S3_BUCKET
    API_POD2 --> S3_BUCKET
    API_POD3 --> S3_BUCKET
    
    WORKER_POD1 --> REDIS_SVC
    WORKER_POD2 --> REDIS_SVC
    NOTIF_POD --> REDIS_SVC
```

## CI/CD Pipeline

```mermaid
graph LR
    A[Git Push] --> B[Run Tests]
    B --> C{Tests Pass?}
    C -->|Yes| D[Build Docker Images]
    C -->|No| Z[Notify Developer]
    D --> E[Push to Registry]
    E --> F[Deploy to Staging]
    F --> G[Run Smoke Tests]
    G --> H{Tests Pass?}
    H -->|Yes| I[Manual Approval]
    H -->|No| Z
    I --> J{Approved?}
    J -->|Yes| K[Deploy to Production]
    J -->|No| L[Cancel Deployment]
    K --> M[Health Check]
    M --> N{Healthy?}
    N -->|Yes| O[Complete]
    N -->|No| P[Rollback]
    P --> Z
```

## Monitoring & Alerting Architecture

```mermaid
graph TB
    subgraph "Application Layer"
        APP1[API Server 1]
        APP2[API Server 2]
        WORKER[Workers]
    end
    
    subgraph "Metrics Collection"
        PROM[Prometheus]
        EXPORTER1[Node Exporter]
        EXPORTER2[Postgres Exporter]
    end
    
    subgraph "Visualization"
        GRAFANA[Grafana<br/>Dashboards]
    end
    
    subgraph "Logging"
        FILEBEAT[Filebeat]
        LOGSTASH[Logstash]
        ELASTIC[Elasticsearch]
        KIBANA[Kibana]
    end
    
    subgraph "Alerting"
        ALERT_MGR[Alert Manager]
        PAGERDUTY[PagerDuty]
        SLACK[Slack]
        EMAIL[Email]
    end
    
    APP1 --> PROM
    APP2 --> PROM
    WORKER --> PROM
    EXPORTER1 --> PROM
    EXPORTER2 --> PROM
    
    PROM --> GRAFANA
    PROM --> ALERT_MGR
    
    APP1 --> FILEBEAT
    APP2 --> FILEBEAT
    WORKER --> FILEBEAT
    
    FILEBEAT --> LOGSTASH
    LOGSTASH --> ELASTIC
    ELASTIC --> KIBANA
    
    ALERT_MGR --> PAGERDUTY
    ALERT_MGR --> SLACK
    ALERT_MGR --> EMAIL
```

## Security Architecture

```mermaid
graph TB
    subgraph "External"
        USER[User/Client]
        ATTACKER[Potential Attacker]
    end
    
    subgraph "Security Layers"
        WAF[Web Application<br/>Firewall]
        RATE_LIMIT[Rate Limiter]
        AUTH[Authentication<br/>JWT + MFA]
        AUTHZ[Authorization<br/>RBAC]
    end
    
    subgraph "Application"
        API[API Server]
        VALIDATOR[Input Validator]
        SANITIZER[XSS Sanitizer]
    end
    
    subgraph "Data Protection"
        ENCRYPT_TRANSIT[TLS 1.3<br/>Encryption]
        ENCRYPT_REST[Database<br/>Encryption]
        VAULT[Secrets Manager]
    end
    
    subgraph "Monitoring"
        IDS[Intrusion Detection]
        AUDIT_LOG[Audit Logging]
        SIEM[SIEM System]
    end
    
    USER --> WAF
    ATTACKER -.->|Blocked| WAF
    WAF --> RATE_LIMIT
    RATE_LIMIT --> AUTH
    AUTH --> AUTHZ
    AUTHZ --> API
    
    API --> VALIDATOR
    VALIDATOR --> SANITIZER
    SANITIZER --> ENCRYPT_TRANSIT
    
    ENCRYPT_TRANSIT --> ENCRYPT_REST
    API --> VAULT
    
    API --> AUDIT_LOG
    WAF --> IDS
    IDS --> SIEM
    AUDIT_LOG --> SIEM
```

---

These diagrams provide visual representations of the key architectural components and flows described in the main technical plan document.