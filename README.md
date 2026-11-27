# BookNest - Online Library Management System

![Project Banner](screenshots/banner.webp)

![Project Type](https://img.shields.io/badge/Project_Type-Full--Stack-blue)
![Primary Language](https://img.shields.io/badge/Primary_Language-PHP_%2F_JavaScript-blue)
![Framework](https://img.shields.io/badge/Framework-Laravel_%2F_Vue.js-orange)
![Runtime / Platform](https://img.shields.io/badge/Runtime_%2F_Platform-PHP_%2F_Node.js-green)
![Package Manager](https://img.shields.io/badge/Package_Manager-Composer_%2F_npm-red)
![Build Tool](https://img.shields.io/badge/Build_Tool-Vite-purple)
![Database](https://img.shields.io/badge/Database-MariaDB-informational)
![Project Status](https://img.shields.io/badge/Project_Status-Production--Ready-success)
![Project Year](https://img.shields.io/badge/Project_Year-2026-blue)
![License](https://img.shields.io/badge/License-MIT-yellow)

## Project Overview

BookNest is a full-stack Online Library Management System designed to streamline library catalog discovery, physical copy tracking, and end-to-end circulation workflows. It provides a public Online Public Access Catalog (OPAC) for visitors, a personal self-service workspace for registered members, and an operational console for librarians and administrators. By combining transactional pessimistic locking, database-level unique allocation guards, policy snapshots on loan headers, and automated background scheduling, BookNest prevents double-allocation race conditions while maintaining full auditability across borrowing, reservation queues, renewals, fines, and damage or loss incidents.

## Key Features

- **Public OPAC Catalog & Bibliographic Discovery**: Supports paginated browsing, partial search across title, author, ISBN, and category, multi-criteria filtering, sorting by title, year, or popularity, and per-copy shelf availability inspection.
- **Role-Based Workspaces (Member, Librarian, Admin)**: Delivers tailored dashboards with active KPIs, nearest due-date alerts, personal reading activity, and administrative operational consoles protected by server-side RBAC permissions.
- **Atomic Loan & Return Circulation**: Processes single- or multi-item loans, optional member self-loan requests, staff approvals, and full or partial item returns inside serialized database transactions with `active_copy_id` uniqueness constraints.
- **FIFO Reservation & Pickup Queue**: Automates waitlist ordering (`Pending`, `Queued`, `Ready`, `Fulfilled`, `Cancelled`, `Expired`), allocates newly available physical copies to eligible members, and enforces configurable pickup expiration windows.
- **Loan Renewals & Automated Late/Incident Fines**: Evaluates renewal eligibility against active reservations and unpaid fine blocks, calculates overdue fines using frozen loan policy snapshots (with weekend/holiday exclusions and rounding rules), and supports partial payments or authorized waivers.
- **Physical Copy Inventory & Incident Tracking**: Separates book titles from individually coded physical copies (`Available`, `Reserved`, `Borrowed`, `Maintenance`, `Damaged`, `Lost`, `Archived`) with before/after inventory event logs and damage/loss incident resolution records.
- **Operational Analytics, CSV Export & Audit Trail**: Provides date-range borrowing trends, popular title rankings, filterable reports across five operational domains with formula-safe UTF-8 CSV exports, and an immutable JSON-diff audit log.
- **Automated Background Scheduler & Daily Backups**: Runs `php artisan library:tick` every minute to expire stale pickup holds, flag overdue loans, allocate queues, and dispatch deduplicated in-app due-date reminders, alongside automated daily MariaDB dumps.

## Tech Stack

| Category | Technology | Purpose |
| :--- | :--- | :--- |
| Frontend Framework | Vue 3 & Vue Router | Single-page application views, lazy-loaded route chunks, and navigation guards |
| Styling & Icons | Tailwind CSS v4 & Lucide Vue | Utility-first responsive styling and UI iconography |
| Build Tooling | Vite | Frontend module bundling, asset optimization, and local API dev proxy |
| Backend Framework | PHP 8.2+ & Laravel 12 | Session-authenticated REST API, Eloquent ORM, validation, and Artisan scheduler |
| Relational Database | MariaDB 11.4 | Transactional persistence, unique active-copy constraints, sessions, and cache store |
| Reverse Proxy & Web Server | Nginx (Alpine) | Serves built SPA static assets and proxies `/api/` requests to Laravel |
| Containerization | Docker & Docker Compose | Orchestrates database, backend, scheduler, frontend, Mailpit, and backup services |
| Testing & Verification | PHPUnit & Node.js Scripts | Automated feature/unit tests and live HTTP smoke/concurrency verification |
| Local Email Testing | Mailpit | Captures password-reset emails in local containerized environments |

## Application Architecture

BookNest runs as a decoupled multi-container web application behind an Nginx entry point. The Vue 3 Single-Page Application communicates over same-origin HTTP REST calls to `/api/*`, which Nginx proxies to the Laravel 12 backend container. Laravel enforces CSRF validation, database-backed session authentication, throttling, and granular RBAC middleware before delegating circulation workflows to transactional services backed by MariaDB 11.4. A dedicated scheduler container executes `library:tick` every minute, while an isolated backup container performs periodic `mariadb-dump` snapshots and Mailpit captures outbound password-recovery emails.

```mermaid
flowchart LR
    User["Browser Client (Visitor / Member / Librarian / Admin)"] --> Nginx["Nginx Container (:8088)"]
    Nginx -->|Static SPA Assets| VueSPA["Vue 3 + Vue Router + Tailwind CSS"]
    Nginx -->|Proxy /api/*| LaravelAPI["Laravel 12 API Container (:8000)"]
    VueSPA -->|Session Cookie + X-CSRF-TOKEN| Nginx
    LaravelAPI -->|Pessimistic Locks & ORM| MariaDB[("MariaDB 11.4 Database")]
    LaravelAPI -->|Password Reset SMTP| Mailpit["Mailpit (:8028)"]
    Scheduler["Laravel Scheduler (library:tick / min)"] -->|Queue Allocation, Overdue & Reminders| MariaDB
    Backup["Backup Service (Daily Dump)"] -->|mariadb-dump| MariaDB
```

## Screenshots / Preview

### 1. Public Landing Page & Hero Search Section
![Public Landing Page & Hero Search Section](screenshots/image1.webp)
The public landing view introduces BookNest with a prominent search bar across titles, authors, and ISBNs alongside live catalog statistics showing available titles and physical copies. Quick category filter chips below the hero let visitors jump directly into curated genres.

### 2. Public OPAC Book Catalog & Filtering View
![Public OPAC Book Catalog & Filtering View](screenshots/image2.webp)
The catalog explorer displays paginated book cards with generated or custom cover artwork, author attribution, categories, and real-time available copy counts. Users can combine keyword search, category pills, and sorting controls to narrow down reading selections.

### 3. Book Detail & Physical Copy Availability View
![Book Detail & Physical Copy Availability View](screenshots/image3.webp)
Each bibliographic detail page presents the full synopsis, publisher, publication year, language, page count, and ISBN alongside direct Borrow Request and Reserve actions. Below the metadata, a live inventory table lists every physical copy's inventory code, shelf location, and availability status.

### 4. About Library & Membership Onboarding Page
![About Library & Membership Onboarding Page](screenshots/image4.webp)
The About page outlines library membership onboarding steps, verification expectations, and borrowing instructions for new visitors. It also displays the library's physical street address and contact email configured in system settings.

### 5. Member Authentication & Login Screen
![Member Authentication & Login Screen](screenshots/image5.webp)
The split-screen authentication view pairs an editorial reading panel with a CSRF-protected login form supporting email/password sign-in, password recovery links, and member self-registration. Session cookies and rate limiting protect all authentication actions.

### 6. Member Personal Dashboard & Reading Summary
![Member Personal Dashboard & Reading Summary](screenshots/image6.webp)
Authenticated members see a personal overview summarizing active loans, active reservations, unpaid fine balances, and unread notifications. An overdue alert banner, a Currently Reading list with due dates, and a chronological activity feed highlight immediate priorities.

### 7. Member Loans & Borrowing History View
![Member Loans & Borrowing History View](screenshots/image7.webp)
The My Loans screen organizes borrowing transactions with status filters, transaction numbers, and per-item loan states including Pending, Active, Overdue, and Returned. Members can cancel pending requests or submit due-date renewal requests directly from eligible loan items.

### 8. Member Reservations & Pickup Queue View
![Member Reservations & Pickup Queue View](screenshots/image8.webp)
Members monitor their reservation statuses—such as Queued, Ready for Pickup, and Expired—along with assigned physical copy codes and pickup deadline timestamps. Ready reservations offer one-click conversion into a loan request or cancellation.

### 9. Member Fines & Payment History View
![Member Fines & Payment History View](screenshots/image9.webp)
The My Fines view itemizes late and damage/loss assessments with total billed amounts, paid totals, remaining balances, and underlying calculation breakdowns. Expandable payment history drawers show individual installment receipts when partial payments are enabled.

### 10. Member Notifications Inbox
![Member Notifications Inbox](screenshots/image10.webp)
The in-app notification inbox delivers automated due-date reminders, reservation readiness notices, and circulation status updates in chronological order. Users can mark individual alerts as read with ownership-verified API calls.

### 11. Member Account Profile & Security Settings
![Member Account Profile & Security Settings](screenshots/image11.webp)
Members can view their unique member number and account status while updating their full name, phone number, and street address. Changing an account email or password requires confirming the current password for security.

### 12. Librarian Operational Dashboard & Due-Date Monitor
![Librarian Operational Dashboard & Due-Date Monitor](screenshots/image12.webp)
Librarians and administrators access a global operational dashboard showing total catalog titles, active transactions, active members, and total outstanding fines. It also surfaces overdue warnings, nearest due items across all borrowers, and live audit activity.

### 13. Librarian Book Circulation & Loan Processing
![Librarian Book Circulation & Loan Processing](screenshots/image13.webp)
The Book Circulation console lets staff record walk-in loans, search by transaction number or inventory code, approve pending member requests, and process full or partial returns. Every state transition updates copy availability and triggers waitlist allocation atomically.

### 14. Librarian Reservations & Queue Management
![Librarian Reservations & Queue Management](screenshots/image14.webp)
Staff manage the library-wide reservation queue with status filters, member attribution, and FIFO queue tracking. Librarians can approve pending reservations or cancel holds with mandatory audit reasons that immediately reallocate copies to the next reader.

### 15. Librarian Fines & Payment Recording
![Librarian Fines & Payment Recording](screenshots/image15.webp)
The Fines & Payments screen tracks unpaid, partially paid, paid, and waived assessments across all members. Staff with `fines.manage` can record Cash, Transfer, or Other payments in full or installments, automatically unblocking eligible member reservations once cleared.

### 16. Librarian Book Catalog Management
![Librarian Book Catalog Management](screenshots/image16.webp)
Authorized catalog managers can search, create, edit, and archive bibliographic titles without losing historical circulation references. Each row displays the primary author, publication year, total copies, currently available count, and active status.

### 17. Librarian Book Copies & Inventory Tracking
![Librarian Book Copies & Inventory Tracking](screenshots/image17.webp)
The Inventory table manages thousands of individual physical copies with unique inventory codes, shelf locations, seven distinct inventory statuses, and physical condition notes. Staff can add batches of up to 100 copies at once or inspect full per-copy event histories.

### 18. Librarian Reference Data Management
![Librarian Reference Data Management](screenshots/image18.webp)
Reference management centralizes master records for Categories, Authors, and Publishers with case-insensitive duplicate prevention. Records are safely archived rather than deleted to preserve historical book metadata integrity.

### 19. Librarian Member & User Management
![Librarian Member & User Management](screenshots/image19.webp)
Staff oversee member registrations, verification approvals, suspensions, expirations, and manual account creation from a filterable directory. Administrators with `users.manage` can also manage staff roles and inspect each user's full loan, reservation, and fine history.

### 20. Librarian Loan Renewal Requests
![Librarian Loan Renewal Requests](screenshots/image20.webp)
The Renewal Requests queue displays pending and processed extension requests alongside old and proposed due dates. Staff can approve extensions according to loan policy snapshots or reject them with a documented reason.

### 21. Librarian Damaged & Lost Book Incidents
![Librarian Damaged & Lost Book Incidents](screenshots/image21.webp)
The Incidents module tracks Damaged, Lost, and Maintenance cases linked to specific physical copies and responsible members. Staff can record replacement fees, attach external evidence URLs, and update resolution notes while updating copy inventory states.

### 22. Library Operational Reports & CSV Export
![Library Operational Reports & CSV Export](screenshots/image22.webp)
The Reporting center generates filterable summaries across Collection & Inventory, Loans, Members, Fines, and Payments using date ranges, statuses, categories, and publishers. Authorized users can export formula-sanitized UTF-8 CSV files with automatic audit logging.

### 23. Librarian Notifications Inbox
![Librarian Notifications Inbox](screenshots/image23.webp)
Staff members receive operational and personal activity notifications within the management workspace sidebar. Each notification entry preserves read/unread timestamps and supports individual acknowledgment.

### 24. Librarian Staff Profile & Account Security
![Librarian Staff Profile & Account Security](screenshots/image24.webp)
Staff accounts share a unified profile interface displaying their assigned role, join date, contact details, and password rotation controls. Updating sensitive credentials validates the current password before saving changes.

### 25. Administrator Library Policy Settings
![Administrator Library Policy Settings](screenshots/image25.webp)
Administrators configure 28 live operational parameters spanning library identity, timezone, date format, self-registration/self-loan toggles, borrowing limits, pickup windows, fine rates, weekend/holiday exclusions, and default incident fees.

### 26. Administrator Role & Permission Matrix
![Administrator Role & Permission Matrix](screenshots/image26.webp)
The Role & Access Control view presents the three system roles—Admin, Librarian, and Member—side by side. Admin retains locked full recovery access and Member remains locked to personal scope, while Librarian's 9+ operational permissions can be customized dynamically.

### 27. Administrator System Audit Log
![Administrator System Audit Log](screenshots/image27.webp)
The Audit Log provides an immutable, searchable chronological trail of critical system actions such as logins, policy updates, fine waivers, report exports, and circulation changes. Administrators can inspect before-and-after JSON snapshots for every recorded event.

## Prerequisites

- **Docker & Docker Compose** (recommended for running the integrated multi-container stack including MariaDB 11.4, PHP 8.5, Nginx, Scheduler, Mailpit, and Backup).
- **PowerShell 5.1+ / 7+** (for running the provided setup, seeding, backup, and test automation scripts on Windows) or a standard POSIX shell.
- **PHP 8.2+** with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `zip`, and `pcntl` extensions, plus **Composer 2** (if running backend commands or PHPUnit locally outside Docker).
- **Node.js 20+ & npm** (for building the Vue 3 frontend or executing `scripts/http-smoke.mjs`).

## Installation & Setup

Follow these steps to initialize environment secrets, build containers, migrate the schema, and seed demo data:

1. Clone the repository and navigate into the project root:
   ```bash
   git clone https://github.com/weztcy/BookNest-Online-Library-Management-System.git
   cd "BookNest - Online Library Management System"
   ```

2. Run the automated setup script (PowerShell) to generate random credentials in `.env`, build Docker images, run database migrations, seed initial roles/settings/demo records, and start all services:
   ```powershell
   ./scripts/setup.ps1
   ```

3. Alternatively, initialize manually without the PowerShell script:
   ```bash
   cp .env.example .env
   # Populate APP_KEY, DB_PASSWORD, DB_ROOT_PASSWORD, and DEMO_PASSWORD in .env
   docker compose up -d --build db backend mailpit
   docker compose exec -T backend php artisan migrate --force
   docker compose exec -T backend php artisan db:seed --force
   docker compose up -d --build frontend scheduler backup
   ```

4. Optionally install frontend dependencies locally if you plan to run the Vite dev server or test scripts from the host:
   ```bash
   cd frontend
   npm ci
   cd ..
   ```

## Usage

Once the stack is running, BookNest is accessible through the Nginx gateway, local Mailpit inbox, and direct backend port:

1. Open the application in your browser at `http://localhost:8088` to browse the public OPAC catalog, view book details, and sign in.
2. Inspect password-reset emails locally via the Mailpit web UI at `http://localhost:8028`.
3. Sign in with the seeded demo accounts (using the password generated in `.env` under `DEMO_PASSWORD`):
   - Administrator: `admin@booknest.local`
   - Librarian: `petugas@booknest.local`
   - Member: `anggota@booknest.local`
4. Optionally seed the large realistic dataset (600+ books, 3,000+ copies, and full circulation history) for load or UI exploration:
   ```powershell
   ./scripts/seed-dummy.ps1
   ```
5. Trigger the background circulation tick manually when testing scheduler behavior outside the 1-minute cron loop:
   ```bash
   docker compose exec -T backend php artisan library:tick
   ```

## Environment Variables

Root orchestration secrets are stored in `.env` (gitignored) and referenced by `compose.yaml`. Never commit real credentials or `.env` files to version control.

| Variable | Description | Example |
| :--- | :--- | :--- |
| `APP_KEY` | Laravel encryption key used for sessions and signed tokens | `base64:<generated-32-byte-key>` |
| `DB_PASSWORD` | MariaDB password for the `booknest` application user | `<generated-secret>` |
| `DB_ROOT_PASSWORD` | MariaDB root password used during container initialization | `<generated-secret>` |
| `DEMO_PASSWORD` | Password assigned to seeded demo accounts (`Admin`, `Librarian`, `Member`) | `<generated-secret>` |

Expected `.env` format (matching `.env.example`):

```dotenv
APP_KEY=base64:YOUR_GENERATED_APP_KEY
DB_PASSWORD=YOUR_GENERATED_DB_PASSWORD
DB_ROOT_PASSWORD=YOUR_GENERATED_ROOT_PASSWORD
DEMO_PASSWORD=YOUR_GENERATED_DEMO_PASSWORD
```

## API Documentation

BookNest exposes a session- and CSRF-authenticated JSON REST API under `/api/*` (defined in `backend/routes/web.php` and documented in full in [API.md](API.md)). All mutation requests (`POST`, `PUT`, `PATCH`, `DELETE`) require an active session cookie and `X-CSRF-TOKEN` header retrieved from `GET /api/csrf`.

| Module | Method | Endpoint | Description | Authentication |
| :--- | :--- | :--- | :--- | :--- |
| Auth | `GET` | `/api/csrf` | Retrieve CSRF token and session cookie | Public |
| Auth | `POST` | `/api/login` | Authenticate user and regenerate session | Public (`6/min`) |
| Auth | `POST` | `/api/register` | Self-register a new member account | Public (`6/min`) |
| Catalog | `GET` | `/api/books` | Search, filter, sort, and paginate books | Public |
| Catalog | `GET` | `/api/books/{book}` | View book metadata and physical copy status | Public |
| Catalog | `POST` / `PUT` | `/api/books` | Create or update a book title | `catalog.manage` |
| Inventory | `POST` / `PUT` | `/api/copies` | Add copy batches or update copy status/shelf | `inventory.manage` |
| Circulation | `POST` | `/api/reservations` | Place a book in the FIFO reservation queue | `auth` (Active Member) |
| Circulation | `POST` | `/api/loans` | Create a single- or multi-item loan | `auth` / `loans.manage` |
| Circulation | `POST` | `/api/loans/{loan}/returns` | Process full/partial returns and calculate fines | `loans.manage` |
| Circulation | `POST` | `/api/loan-items/{item}/renew` | Request or approve a due-date extension | `auth` / `loans.manage` |
| Fines | `POST` | `/api/fines/{fine}/payments` | Record full or partial fine payments | `fines.manage` |
| Fines | `POST` | `/api/fines/{fine}/waive` | Waive an unpaid fine with audit reason | `fines.waive` |
| Reports & Admin | `GET` | `/api/reports` | Generate operational analytics or export CSV | `reports.view` / `reports.export` |
| Reports & Admin | `GET` / `PUT` | `/api/settings` | Read or update the 28 library policy settings | `settings.manage` |
| Reports & Admin | `GET` / `PUT` | `/api/roles` | Inspect or update dynamic role permissions | `roles.manage` |
| Reports & Admin | `GET` | `/api/audit` | Query paginated system audit log entries | `audit.view` |

Example authenticated loan creation request:

```bash
curl -s -c cookies.txt http://localhost:8089/api/csrf
curl -s -b cookies.txt -c cookies.txt -X POST http://localhost:8089/api/login \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: <CSRF_TOKEN>" \
  -d '{"email":"petugas@booknest.local","password":"<DEMO_PASSWORD>"}'

curl -s -b cookies.txt -X POST http://localhost:8089/api/loans \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: <CSRF_TOKEN>" \
  -d '{"user_id":3,"copy_ids":[5,8]}'
```

## Database Configuration

BookNest uses **MariaDB 11.4** for primary relational persistence, database-backed sessions (`SESSION_DRIVER=database`), and cache storage (`CACHE_STORE=database`). Schema tables are defined in `backend/database/migrations/2026_11_10_000001_create_library_tables.php`, including a database-level `UNIQUE` index on `loan_items.active_copy_id` to guarantee a physical copy can never hold two active loan allocations simultaneously.

1. Apply database migrations and seed default roles, policies, and starter catalog items:
   ```bash
   docker compose exec -T backend php artisan migrate --force
   docker compose exec -T backend php artisan db:seed --force
   ```

2. Create an on-demand SQL dump and verify restore integrity into an isolated `booknest_restore_check` schema without overwriting live data:
   ```powershell
   ./scripts/backup.ps1
   ./scripts/verify-backup.ps1
   ```

## Authentication & Authorization

Authentication relies on Laravel's stateful `web` session guard (`booknest_session` cookie with `HttpOnly` and `SameSite=lax`) paired with CSRF token verification on all state-changing endpoints. Authorization is enforced server-side via the `auth` and custom `permission:<code>` (`App\Http\Middleware\Permission`) middleware:

- **Throttling & Password Security**: Public `login`, `register`, and `reset-password` endpoints are rate-limited to 6 requests/minute, and `forgot-password` to 3 requests/minute; password resets expire after 60 minutes and revoke all existing user sessions.
- **Admin Role**: Retains all 14 system permissions (`catalog.manage`, `inventory.manage`, `members.manage`, `reservations.manage`, `loans.manage`, `fines.manage`, `fines.waive`, `incidents.manage`, `reports.view`, `reports.export`, `settings.manage`, `users.manage`, `roles.manage`, `audit.view`) and cannot be locked out.
- **Librarian Role**: Defaults to 9 operational permissions covering catalog, inventory, members, circulation, fine payments, incidents, and reports, and can be customized dynamically by an Administrator.
- **Member Role**: Restricted to `[]` operational permissions and enforced ownership checks so members can only view or act upon their own loans, reservations, fines, notifications, and profile.

## Testing

The repository includes an automated PHPUnit feature and unit test suite (running against SQLite `:memory:` with safety guards in `TestCase.php`), a Vite frontend production build check, and live HTTP integration/concurrency smoke scripts. Recorded verification results are documented in [docs/VERIFICATION.md](docs/VERIFICATION.md) and [docs/test-results.txt](docs/test-results.txt) (23 PHPUnit tests, 150 assertions, plus 139 HTTP integration checks).

- **Backend Feature & Unit Suite**: Covers registration, authentication, RBAC permissions, data isolation, catalog/inventory rules, atomic loan/return/rollback behavior, concurrent double-allocation prevention, FIFO reservation queues, fine calculations (weekends/holidays/rounding), waivers, deduplicated notifications, and CSV exports.
- **Frontend Production Build**: Validates Vue 3 SFC compilation, Tailwind CSS bundling, and dynamic route chunk splitting via Vite.
- **Live HTTP & Concurrency Smoke Suite**: Exercises CSRF enforcement (`419`), auth guards (`401`/`403`), end-to-end circulation flows, and parallel loan requests against MariaDB.

Run the full verification pipeline:

```powershell
# Run PHPUnit backend tests, frontend Vite build, and live HTTP smoke suite
./scripts/test.ps1
```

Or run individual checks directly:

```bash
docker compose exec -T backend php artisan test
cd frontend && npm run build
node scripts/http-smoke.mjs
```

## Build & Deployment

BookNest is packaged for containerized deployment via `compose.yaml`, `backend/Dockerfile`, and `frontend/Dockerfile`:

1. **Multi-Stage Frontend Image**: `frontend/Dockerfile` compiles the Vue 3 SPA with Node 22 Alpine (`npm ci && npm run build`) and serves the static bundle via `nginx:alpine` using `frontend/nginx.conf`, which proxies `/api/` traffic directly to `http://backend:8000`.
2. **Backend & Scheduler Images**: `backend/Dockerfile` builds a PHP 8.5 CLI image with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `zip`, `pcntl`, and optimized Composer autoloader, running both the multi-worker HTTP server (`PHP_CLI_SERVER_WORKERS: 4`) and the `php artisan schedule:work` daemon.
3. **Production Deployment Checklist**:
   ```bash
   # Build and launch all 6 containers in detached mode
   docker compose up -d --build
   # Verify health and run migrations
   docker compose exec -T backend php artisan migrate --force
   ```
   Ensure `.env` secrets are provisioned securely, expose port `80` behind an HTTPS reverse proxy in production environments, and configure an external SMTP relay in place of Mailpit.

## Contributing

Contributions are welcome to improve features, fix bugs, or expand test coverage. Please follow this standard workflow:

1. Fork the repository.
2. Create a feature or bugfix branch for your change (`git checkout -b feat/your-feature`).
3. Implement and verify your changes against the backend and frontend test suites.
4. Commit your changes clearly and push the branch to your fork.
5. Open a pull request describing the motivation, changes made, and verification performed.

## License

This project is licensed under the MIT License.
See the [LICENSE](LICENSE) file for details.

## Author & Contact

**Yohanes Dimas Pratama**

- GitHub: [github.com/weztcy](https://github.com/weztcy)
- Portfolio: [yohanesdimas.com](https://yohanesdimas.com)
- LinkedIn: [linkedin.com/in/yohanes-dimas](https://www.linkedin.com/in/yohanes-dimas)
