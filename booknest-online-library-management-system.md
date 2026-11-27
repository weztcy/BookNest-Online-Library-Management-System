# Portfolio Project Data — BookNest - Online Library Management System

- **Category:** `web-development` (`Web Development`)
- **Accent Color:** `cyan`
- **Target Assets Folder:** `public/images/projects/booknest_online_library_management/`
- **Required Local Images:** `banner.webp`, `image01.webp` .. `image27.webp`

## TypeScript Data (`ProjectCaseStudy`)

```typescript
{
  "id": "booknest-online-library-management-system",
  "code": "PRO-73 // WEB-19",
  "title": "BookNest - Online Library Management System",
  "category": "web-development",
  "categoryLabel": "Website",
  "year": "2026",
  "status": "Completed",
  "accentColor": "cyan",
  "repoUrl": "https://github.com/weztcy/BookNest-Online-Library-Management-System",
  "license": "MIT License",
  "banner": "/images/projects/booknest_online_library_management/banner.webp",
  "summary": "Full-stack library management system with OPAC catalog, FIFO reservations, atomic loan circulation, fine calculation, RBAC, and audit logging.",
  "projectDescription": "BookNest is a full-stack online library management system uniting a Vue 3 OPAC and role-based workspace with a Laravel 12 REST API and MariaDB backend. It enforces atomic loan circulation, FIFO reservation queues, automated fine billing, incident tracking, CSV reports, and granular RBAC.",
  "architectureSummary": "Vue 3 SPA routes through Nginx reverse proxy to a session-authenticated Laravel 12 REST API backed by MariaDB 11.4, a minute-level scheduler, and daily SQL dumps.",
  "techStack": [
    "PHP",
    "Laravel",
    "Vue.js",
    "Vue Router",
    "Tailwind CSS",
    "Vite",
    "JavaScript",
    "MariaDB",
    "Nginx",
    "Docker",
    "PHPUnit",
    "Mailpit"
  ],
  "telemetryMatrix": {
    "projectType": "Full-Stack Web Application",
    "targetPlatform": "Web Browser & Docker Containers",
    "primaryDomain": "Library Circulation & OPAC",
    "architecturePipeline": "Vue SPA -> Nginx -> Laravel API -> MariaDB",
    "testingAndAudit": "23 PHPUnit & 139 HTTP Checks Passed",
    "projectStatus": "Completed",
    "projectYear": "2026"
  },
  "projectInfo": {
    "projectType": "Full-Stack Web Application",
    "developmentStatus": "Completed",
    "developmentYear": "2026",
    "platform": "Web Browser (Desktop & Mobile)",
    "projectCategory": "Web Development"
  },
  "projectBackground": "Libraries managing physical collections across walk-in counters and online member requests often suffer from stock desynchronization, manual fine miscalculations, and unlogged policy changes. BookNest was engineered to unify public discovery, member self-service, and staff circulation under strict database integrity guarantees.",
  "problemStatements": [
    {
      "title": "Concurrent Copy Double-Allocation",
      "description": "Simultaneous borrowing requests from multiple counters or online members can race to claim the same physical book copy without deterministic row locking and schema uniqueness enforcement.",
      "issueCode": "ISSUE_01"
    },
    {
      "title": "Policy Drift on Historical Loans",
      "description": "Updating global loan durations or daily overdue fine rates can retroactively alter active or overdue loans if policy rules are evaluated dynamically instead of snapshotted at checkout.",
      "issueCode": "ISSUE_02"
    },
    {
      "title": "Fragmented Reservation & Fine Enforcement",
      "description": "Waitlist queues, pickup expirations, and unpaid fine blocks easily fall out of sync when status transitions and notifications rely on manual staff checks rather than automated scheduling.",
      "issueCode": "ISSUE_03"
    },
    {
      "title": "Unbounded Operational Permissions & Audit Gaps",
      "description": "Sharing flat staff logins without granular permission boundaries or before-and-after change logs prevents accountability across fine waivers, catalog edits, and report exports.",
      "issueCode": "ISSUE_04"
    }
  ],
  "projectObjectives": [
    {
      "title": "Zero Double-Allocation Under Concurrency",
      "description": "Guarantee mathematically that each physical copy holds at most one active or pending loan allocation through deterministic pessimistic locking and a database unique active-copy constraint.",
      "targetTag": "TARGET_01"
    },
    {
      "title": "Immutable Policy Snapshots & Transparent Fines",
      "description": "Persist active lending and fine parameters on each loan header while calculating overdue charges by calendar date with configurable weekend, holiday, and rounding rules.",
      "targetTag": "TARGET_02"
    },
    {
      "title": "Automated FIFO Queue & Reminder Engine",
      "description": "Run a minute-level background scheduler to expire unclaimed pickup holds, flag overdue loans, reallocate freed copies in FIFO order, and issue deduplicated member notifications.",
      "targetTag": "TARGET_03"
    },
    {
      "title": "Granular RBAC & Verifiable Auditability",
      "description": "Enforce server-side role permissions across 14 capabilities, maintain immutable inventory event histories, and log before-and-after JSON diffs for every administrative mutation.",
      "targetTag": "TARGET_04"
    }
  ],
  "coreFeatures": [
    {
      "title": "Public OPAC & Per-Copy Availability",
      "description": "Provides paginated catalog search across titles, authors, ISBNs, and categories with popularity/year sorting and real-time shelf and copy-status tables.",
      "badge": "OPAC"
    },
    {
      "title": "Atomic Multi-Item Circulation & Partial Returns",
      "description": "Supports member self-loan requests, staff checkout, approval workflows, and partial item returns with per-item condition assessment and automatic incident/fine generation.",
      "badge": "Circulation"
    },
    {
      "title": "FIFO Reservation Waitlist & Pickup Holds",
      "description": "Maintains strict first-in-first-out reservation queues, allocates freed copies to eligible members with timed pickup deadlines, and automatically promotes the next reader upon cancellation or expiry.",
      "badge": "Reservations"
    },
    {
      "title": "Due-Date Renewals & Policy Snapshots",
      "description": "Validates renewal limits, unpaid fine blocks, and competing reservations before extending due dates while preserving historical loan policies on every transaction.",
      "badge": "Renewals"
    },
    {
      "title": "Fine Billing, Partial Payments & Waivers",
      "description": "Computes late and damage/loss fines transparently, records Cash/Transfer/Other installment payments, and restricts fine waivers to authorized Admin roles with mandatory audit reasons.",
      "badge": "Finance"
    },
    {
      "title": "Physical Inventory & Damage/Loss Incidents",
      "description": "Tracks up to 100 batch-registered copies per request across seven lifecycle states alongside full inventory event histories and resolvable book incident records.",
      "badge": "Inventory"
    },
    {
      "title": "Operational Reports & Formula-Safe CSV Export",
      "description": "Delivers filterable analytics across collection, loans, members, fines, and payments with UTF-8 BOM CSV downloads sanitized against spreadsheet formula injection.",
      "badge": "Analytics"
    },
    {
      "title": "Dynamic RBAC, Policy Console & Audit Trail",
      "description": "Allows administrators to tune 28 library policies, customize Librarian permissions across 9+ capabilities, and inspect chronological before/after JSON diffs.",
      "badge": "Security"
    }
  ],
  "interfaceShowcase": [
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image01.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image02.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image03.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image04.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image05.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image06.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image07.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image08.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image09.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image10.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image11.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image12.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image13.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image14.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image15.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image16.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image17.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image18.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image19.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image20.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image21.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image22.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image23.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image24.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image25.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image26.webp"
    },
    {
      "imageUrl": "/images/projects/booknest_online_library_management/image27.webp"
    }
  ],
  "userFlow": {
    "summary": "Readers discover titles in the public OPAC, authenticate via session-protected forms, and place reservations or self-loan requests. Staff verify pending requests, process returns with automated fine assessment, and oversee inventory, policies, and audit trails in one workspace.",
    "steps": [
      {
        "step": "01",
        "title": "Browse OPAC & Inspect Copy Shelves",
        "description": "Visitors filter the public catalog by keyword, category, author, publisher, or availability and inspect physical copy inventory codes and shelf locations.",
        "actorOrNode": "Visitor / Catalog.vue & BookDetail.vue"
      },
      {
        "step": "02",
        "title": "Authenticate & Verify Membership",
        "description": "Users sign in or self-register through CSRF-protected endpoints; pending members await staff verification before gaining active circulation eligibility.",
        "actorOrNode": "Member / AuthController"
      },
      {
        "step": "03",
        "title": "Reserve Queued Titles or Request Loans",
        "description": "Active members without unpaid fine blocks place FIFO reservations or submit multi-copy self-loan requests, holding copies atomically in Reserved status.",
        "actorOrNode": "Member / Circulation Service"
      },
      {
        "step": "04",
        "title": "Approve Checkout & Track Due Dates",
        "description": "Librarians approve pending loans or record walk-in checkouts, marking copies Borrowed, fulfilling ready reservations, and snapping policy rules onto the loan header.",
        "actorOrNode": "Librarian / CirculationController"
      },
      {
        "step": "05",
        "title": "Automated Tick, Renewals & Partial Returns",
        "description": "The minute-level scheduler flags overdue items and sends deduplicated reminders, while members request renewals and librarians record partial returns, incidents, and fine payments.",
        "actorOrNode": "Scheduler & Librarian / Policy Engine"
      },
      {
        "step": "06",
        "title": "Export Reports & Audit System Changes",
        "description": "Staff generate date-filtered analytics and formula-safe CSV exports while administrators review immutable JSON-diff audit logs and adjust library policies.",
        "actorOrNode": "Admin / ReportController & AdminController"
      }
    ]
  },
  "systemArchitecture": {
    "summary": "BookNest follows a containerized decoupled architecture: Nginx serves the Vite-compiled Vue 3 SPA and proxies /api/* traffic to a multi-worker Laravel 12 REST API backed by MariaDB 11.4, a dedicated Artisan scheduler container, Mailpit, and automated daily SQL backup dumps.",
    "layers": [
      {
        "name": "Presentation & Routing Layer",
        "role": "Delivers responsive OPAC views, lazy-loaded workspace routes, CSRF token synchronization, and client-side permission navigation guards.",
        "components": [
          "Vue 3 SPA",
          "Vue Router",
          "Tailwind CSS",
          "Nginx Reverse Proxy"
        ]
      },
      {
        "name": "API Gateway & Security Middleware",
        "role": "Enforces HttpOnly session authentication, CSRF validation, authentication rate throttling, and per-endpoint RBAC permission checks.",
        "components": [
          "Laravel Web Guard",
          "CSRF Middleware",
          "Permission Middleware",
          "Throttle Limiter"
        ]
      },
      {
        "name": "Transactional Domain & Scheduler Layer",
        "role": "Executes serialized circulation state transitions, FIFO waitlist allocation, calendar-date fine calculation, and minute-level background ticks.",
        "components": [
          "Circulation Service",
          "Policy Service",
          "Activity Audit Service",
          "Artisan library:tick Scheduler"
        ]
      },
      {
        "name": "Persistence & Recovery Layer",
        "role": "Stores relational library entities, database sessions/caches, unique active-copy guards, and automated daily MariaDB backup dumps.",
        "components": [
          "MariaDB 11.4",
          "Database Sessions & Cache",
          "Daily mariadb-dump Service",
          "Mailpit SMTP Sandbox"
        ]
      }
    ]
  },
  "databaseDataFlow": {
    "type": "Database Schema / ERD",
    "summary": "Separates bibliographic titles from individually tracked physical copies and enforces single-active-allocation integrity via unique foreign constraints alongside append-only financial, inventory, and audit records.",
    "entitiesOrPipelines": [
      {
        "name": "users & roles",
        "type": "Table",
        "fields": [
          "id",
          "role_id",
          "status",
          "member_number",
          "email",
          "permissions"
        ]
      },
      {
        "name": "books & book_copies",
        "type": "Table",
        "fields": [
          "id",
          "isbn",
          "publisher_id",
          "inventory_code",
          "status",
          "shelf",
          "condition"
        ]
      },
      {
        "name": "loans & loan_items",
        "type": "Table",
        "fields": [
          "number",
          "user_id",
          "policy",
          "book_copy_id",
          "active_copy_id",
          "due_date",
          "returned_at"
        ]
      },
      {
        "name": "reservations & renewals",
        "type": "Table",
        "fields": [
          "number",
          "book_id",
          "book_copy_id",
          "status",
          "expires_at",
          "old_due_date",
          "new_due_date"
        ]
      },
      {
        "name": "fines & fine_payments",
        "type": "Table",
        "fields": [
          "type",
          "amount",
          "paid",
          "status",
          "calculation",
          "method",
          "paid_at"
        ]
      },
      {
        "name": "book_incidents & inventory_events",
        "type": "Table",
        "fields": [
          "book_copy_id",
          "type",
          "status",
          "resolution",
          "before",
          "after",
          "reason"
        ]
      },
      {
        "name": "app_notifications & audit_logs",
        "type": "Table",
        "fields": [
          "event_key",
          "read_at",
          "actor_id",
          "action",
          "entity_type",
          "before",
          "after"
        ]
      }
    ]
  },
  "technicalImplementation": [
    {
      "category": "Concurrency",
      "title": "Deterministic Pessimistic Locking & Unique Guard",
      "description": "Circulation::atomic() wraps every inventory-mutating flow in a MariaDB transaction that locks LibrarySetting row 1 first before locking BookCopy records, backed by a schema-level UNIQUE constraint on loan_items.active_copy_id so parallel checkout requests cannot double-allocate a copy.",
      "badge": "ACID Locking"
    },
    {
      "category": "Business Logic",
      "title": "Policy Snapshots & Calendar-Date Fine Engine",
      "description": "Checkout persists the active policy JSON directly onto the Loan record so later administrative changes never mutate existing loans. Return processing calculates overdue days using the library timezone, optionally skipping weekends and configured holiday dates with configurable rounding.",
      "badge": "Policy Engine"
    },
    {
      "category": "Automation",
      "title": "Deduplicated Scheduler & FIFO Reallocation",
      "description": "The Artisan command library:tick executes every minute in a dedicated container to expire timed-out Ready reservations, mark overdue loans, re-run FIFO queue allocation, and create reminders keyed by unique event_key hashes to prevent duplicate notifications.",
      "badge": "Scheduler"
    },
    {
      "category": "Security",
      "title": "CSRF, Ownership Checks & Formula-Safe Exports",
      "description": "All write endpoints require Laravel session cookies and X-CSRF-TOKEN validation, enforce server-side role permissions and record ownership, rate-limit authentication routes, and prefix spreadsheet formula characters in UTF-8 BOM CSV exports.",
      "badge": "Hardened API"
    }
  ],
  "primaryTechSpecs": {
    "programmingLanguage": "PHP & JavaScript",
    "framework": "Laravel & Vue.js",
    "database": "MariaDB"
  },
  "architectureQuality": {
    "badges": [
      "Atomic Circulation Locks",
      "Dynamic RBAC Guards",
      "Immutable Audit Trail",
      "Automated Scheduler Tick"
    ]
  }
}
```
