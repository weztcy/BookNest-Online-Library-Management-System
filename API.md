# BookNest — API Documentation

BookNest is an **Online Library Management System** built with **PHP 8.2+**, **Laravel 12**, and **MariaDB 11.4** (`mysql` connection), using database-backed session and cache storage (`SESSION_DRIVER=database`, `CACHE_STORE=database`) along with Laravel Scheduler (`library:tick` every minute) for reservation expiration, overdue detection, and due-date reminders.

The backend provides a session- & CSRF-based REST API under the `/api` prefix (defined in `routes/web.php`), serving authentication, public OPAC catalog, copy inventory management, borrowing/reservation/renewal circulation, fines & payments, book incidents, reporting & CSV export, dynamic RBAC, and audit logs.

---

## 1. General Information & Base URL

| Environment | Base URL | Description |
| :--- | :--- | :--- |
| **Frontend / App URL (Docker Nginx)** | `http://localhost:8088` | `APP_URL` / `FRONTEND_URL` in `compose.yaml` (proxies to backend) |
| **Backend Direct (Docker)** | `http://localhost:8089` | Port `127.0.0.1:8089:8000` in `compose.yaml` |
| **Backend Local (`php artisan serve`)** | `http://localhost:8000` | Default Laravel CLI port |
| **API Prefix** | `/api` | All API endpoints reside under `/api/*` |
| **Framework Health Check** | `GET /up` | Built-in Laravel health check (outside `/api` prefix) |

### Request & Response Format
- **Request Content-Type**: `application/json` (or `application/x-www-form-urlencoded`).
- **Response Content-Type**: `application/json` (except `GET /api/reports?export=1` which returns `text/csv; charset=UTF-8` with UTF-8 BOM).
- **Timestamp & Date Format**:
  - `timestamp`/`datetime` columns are serialized in Laravel ISO 8601 UTC format (`2026-11-27T07:22:53.000000Z`).
  - `date` columns (`due_date`, `acquired_at`, `paid_at`, `occurred_at`) are formatted as `YYYY-MM-DD`, or for `LoanItem.due_date` cast as `'date'` by Eloquent, serialized as ISO 8601 (`2026-12-11T00:00:00.000000Z`), while query filters use `Y-m-d`.
- **ID Type**: Auto-increment unsigned integer (`bigint`). Transaction numbers use unique strings (`MBR-xxxxxxxxxx`, `RSV-YYMMDD-xxxxxxxx`, `PJM-YYMMDD-xxxxxxxx`).

---

## 2. Authentication & Authorization

### 2.1 Authentication & CSRF Mechanism
Because all API routes are registered in `routes/web.php`, authentication uses **Laravel Session Cookie (`web` guard)** with built-in `web` middleware **CSRF token** protection:
- **Session Cookie**: `booknest_session` (`HttpOnly=true`, `SameSite=lax`, default lifetime `120` minutes, stored in the `sessions` table).
- **CSRF Token**:
  1. The client calls `GET /api/csrf` to obtain `{"token": "..."}` (and `XSRF-TOKEN` + `booknest_session` cookies).
  2. Every mutation request (`POST`, `PUT`, `PATCH`, `DELETE`) must send this token in the `X-CSRF-TOKEN: <token>` header (or `X-XSRF-TOKEN` from cookie, or `_token` field) along with the session cookie.
- **Login, Register, Logout & Password Reset Flow**:
  - `POST /api/login`: Validates credentials, runs `session()->regenerate()`, records an `auth.login` audit, and returns `user` data with its `role` relation.
  - `POST /api/register`: If `self_registration` is enabled, creates a user with the `Member` role (status `Pending` if `registration_approval=true`, or `Active` if `false`), logs them in automatically, and returns `201`.
  - `POST /api/logout`: Records an `auth.logout` audit, logs out, calls `invalidate()` on the session, and `regenerateToken()`.
  - `POST /api/reset-password`: Changes the password using a token (valid for 60 minutes, 60-second throttle on the `users` broker), then deletes all user sessions from the `sessions` table.

### 2.2 Role & Permission Table (RBAC)
Permissions are checked via the `auth` and `permission:<code>` (`App\Http\Middleware\Permission`) middleware, which requires `user.status === 'Active'`, `user.isStaff()` (`role.name` is `Admin` or `Librarian`), and `role.permissions` containing the requested `<code>`.

| Role | Status & Properties | Default Permissions (`LibrarySeeder`) | Access Scope |
| :--- | :--- | :--- | :--- |
| **`Admin`** | Staff (`isStaff() = true`), permissions **cannot be modified** via `PUT /api/roles/{role}` | All 14 permissions: `catalog.manage`, `inventory.manage`, `members.manage`, `reservations.manage`, `loans.manage`, `fines.manage`, `fines.waive`, `incidents.manage`, `reports.view`, `reports.export`, `settings.manage`, `users.manage`, `roles.manage`, `audit.view` | Full access to all catalog, circulation, fine & fine waiver (`waive`), user/staff management, policy settings, roles, reports, and audit log endpoints. |
| **`Librarian`** | Staff (`isStaff() = true`), permissions can be customized by Admin | 9 permissions: `catalog.manage`, `inventory.manage`, `members.manage`, `reservations.manage`, `loans.manage`, `fines.manage`, `incidents.manage`, `reports.view`, `reports.export` | Manages books, references, copies, members (`Member`), reservations, loans, returns, renewals, fine payments, book incidents, and reports. Lacks access to `fines.waive`, `settings.manage`, `users.manage`, `roles.manage`, `audit.view`. |
| **`Member`** | Non-staff (`isStaff() = false`), permissions must always be empty (`[]`) | `[]` | Views public catalog, personal dashboard, personal notifications, creates/cancels own reservations & loans (if `self_loan=true` & status `Active`), requests renewals, and views own loans & fines. |

---

## 3. Standard Response Format & Error Handling

### 3.1 Success Response Patterns
BookNest returns JSON directly from Laravel controllers without an extra wrapper:
- **Single resource**: Eloquent JSON object (e.g., `Book`, `Loan`, `Reservation`, `Fine`, or `{"user": {...}}`).
- **List / Collection (non-paginated)**: JSON array (`[...]`), such as in `GET /api/references/{type}` and `GET /api/user-roles`.
- **Pagination (Laravel `LengthAwarePaginator`)**:
  ```json
  {
    "current_page": 1,
    "data": [ ... ],
    "first_page_url": "http://localhost:8089/api/books?page=1",
    "from": 1,
    "last_page": 2,
    "last_page_url": "http://localhost:8089/api/books?page=2",
    "links": [ ... ],
    "next_page_url": "http://localhost:8089/api/books?page=2",
    "path": "http://localhost:8089/api/books",
    "per_page": 12,
    "prev_page_url": null,
    "to": 12,
    "total": 16
  }
  ```

### 3.2 Error Response Pattern
Per `bootstrap/app.php` (`$exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*'))`):
- **General errors (401, 403, 404, 419, 429, 500)**:
  ```json
  {
    "message": "Anda tidak memiliki izin untuk tindakan ini."
  }
  ```
- **Validation / business rule errors (`422 Unprocessable Content`)**: Both `$r->validate(...)` and business errors via `Circulation::fail(...)` (`ValidationException::withMessages(['transaction' => ...])`) return:
  ```json
  {
    "message": "Selesaikan denda sebelum membuat transaksi baru.",
    "errors": {
      "transaction": [
        "Selesaikan denda sebelum membuat transaksi baru."
      ]
    }
  }
  ```

### 3.3 HTTP Status Code Table

| Status Code | Usage in BookNest |
| :--- | :--- |
| `200 OK` | Successful `GET`, `PUT`, `PATCH`, and `POST` update/approval/payment/export requests. |
| `201 Created` | New member registration (`POST /api/register`), creating books/references/users/loans/reservations/incidents via Eloquent `create()`. |
| `401 Unauthorized` | Unauthenticated session on `auth` middleware routes. |
| `403 Forbidden` | Missing required permission, inactive staff account, self-registration disabled, or attempting to access another user's data. |
| `404 Not Found` | Eloquent model (`{book}`, `{loan}`, `{copy}`, etc.) not found, archived book for non-catalog-managers, or invalid reference `{type}`. |
| `419 Page Expired` | Missing or invalid CSRF token on mutation requests. |
| `422 Unprocessable Content` | Input validation or business rule failure (`Circulation::fail`, login failure, loan limit reached, copy unavailable, etc.). |
| `429 Too Many Requests` | Exceeded throttle limit on `login`/`register`/`reset-password` (`6/min`) or `forgot-password` (`3/min`). |
| `500 Internal Server Error` | Unexpected server or database error. |

---

## 4. Endpoint Summary (Quick Reference)

| Module | Method | Endpoint | Auth / Role | Description |
| :--- | :--- | :--- | :--- | :--- |
| **System & Auth** | `GET` | `/up` | Public | Laravel health check |
| **System & Auth** | `GET` | `/api/csrf` | Public | Get CSRF token for mutation requests |
| **System & Auth** | `GET` | `/api/me` | Optional | Get logged-in user data (or `{"user": null}`) |
| **System & Auth** | `POST` | `/api/login` | Public (6/min) | Log in with email & password |
| **System & Auth** | `POST` | `/api/register` | Public (6/min) | Self-registration for new members |
| **System & Auth** | `POST` | `/api/forgot-password` | Public (3/min) | Send password reset link via email |
| **System & Auth** | `POST` | `/api/reset-password` | Public (6/min) | Reset password with token |
| **System & Auth** | `POST` | `/api/logout` | `auth` | End login session |
| **System & Auth** | `PUT` | `/api/profile` | `auth` | Update own profile, email, or password |
| **Catalog & Ref** | `GET` | `/api/info` | Public | Library info, summary policy, references, collection counts |
| **Catalog & Ref** | `GET` | `/api/books` | Public | Search & filter book catalog (paginated) |
| **Catalog & Ref** | `GET` | `/api/books/{book}` | Public | Book details & copy statuses |
| **Catalog & Ref** | `POST` | `/api/books` | `catalog.manage` | Add new book title |
| **Catalog & Ref** | `PUT` | `/api/books/{book}` | `catalog.manage` | Update book data |
| **Catalog & Ref** | `GET` | `/api/references/{type}` | `catalog.manage` | List authors / categories / publishers |
| **Catalog & Ref** | `POST` | `/api/references/{type}` | `catalog.manage` | Add author / category / publisher |
| **Catalog & Ref** | `PUT` | `/api/references/{type}/{id}` | `catalog.manage` | Update author / category / publisher |
| **Inventory** | `GET` | `/api/copies` | `inventory.manage` | List book copies (paginated & filtered) |
| **Inventory** | `GET` | `/api/copies/{copy}` | `inventory.manage` | Copy details with event history |
| **Inventory** | `POST` | `/api/copies` | `inventory.manage` | Add batch of new copies (max 100) |
| **Inventory** | `PUT` | `/api/copies/{copy}` | `inventory.manage` | Change copy status, shelf, or condition |
| **Circulation** | `GET` | `/api/reservations` | `auth` / `reservations.manage` | List reservations (own or all if staff) |
| **Circulation** | `POST` | `/api/reservations` | `auth` | Create book reservation |
| **Circulation** | `POST` | `/api/reservations/{reservation}/action` | `auth` / `reservations.manage` | Approve (`approve`) or cancel (`cancel`) reservation |
| **Circulation** | `GET` | `/api/loans` | `auth` / `loans.manage` | List loans (own or all if staff) |
| **Circulation** | `POST` | `/api/loans` | `auth` / `loans.manage` | Create new loan (self-service or by staff) |
| **Circulation** | `GET` | `/api/loans/{loan}` | `auth` / `loans.manage` | Loan details with items & renewals |
| **Circulation** | `POST` | `/api/loans/{loan}/action` | `auth` / `loans.manage` | Approve (`approve`) or cancel (`cancel`) request |
| **Circulation** | `POST` | `/api/loans/{loan}/returns` | `loans.manage` | Record item returns & calculate fines automatically |
| **Circulation** | `POST` | `/api/loan-items/{item}/renew` | `auth` / `loans.manage` | Request due-date renewal for a loan item |
| **Circulation** | `GET` | `/api/renewals` | `loans.manage` | List all renewal requests |
| **Circulation** | `POST` | `/api/renewals/{renewal}/action` | `loans.manage` | Approve (`approve`) or reject (`reject`) renewal |
| **Fines & Notif** | `GET` | `/api/fines` | `auth` / `fines.manage` | List fines (own or all if staff) |
| **Fines & Notif** | `POST` | `/api/fines/{fine}/payments` | `fines.manage` | Record fine payment (full or installment) |
| **Fines & Notif** | `POST` | `/api/fines/{fine}/waive` | `fines.waive` | Waive a fine |
| **Fines & Notif** | `GET` | `/api/notifications` | `auth` | List current user's app notifications |
| **Fines & Notif** | `PATCH` | `/api/notifications/{notification}` | `auth` | Mark one notification as read |
| **Members & Incidents** | `GET` | `/api/users` | `members.manage` | List users/members (filtered & paginated) |
| **Members & Incidents** | `GET` | `/api/users/{user}` | `members.manage` | User details with loan, reservation, fine history |
| **Members & Incidents** | `POST` | `/api/users` | `members.manage` | Create new member or staff account |
| **Members & Incidents** | `PUT` | `/api/users/{user}` | `members.manage` | Update user data, status, or role |
| **Members & Incidents** | `GET` | `/api/incidents` | `incidents.manage` | List book damage/loss incident cases |
| **Members & Incidents** | `POST` | `/api/incidents` | `incidents.manage` | Record new book incident (+ optional fine) |
| **Members & Incidents** | `PUT` | `/api/incidents/{incident}` | `incidents.manage` | Update/resolve book incident |
| **Reports & Admin** | `GET` | `/api/dashboard` | `auth` | Metrics summary, trends, popular books, activity |
| **Reports & Admin** | `GET` | `/api/reports` | `reports.view` (+`reports.export`) | Analytics JSON report or CSV export |
| **Reports & Admin** | `GET` | `/api/settings` | `settings.manage` | Get all library policy configurations |
| **Reports & Admin** | `PUT` | `/api/settings` | `settings.manage` | Save library policy configurations |
| **Reports & Admin** | `GET` | `/api/roles` | `roles.manage` | List roles and available permissions |
| **Reports & Admin** | `PUT` | `/api/roles/{role}` | `roles.manage` | Update permission list for a role |
| **Reports & Admin** | `GET` | `/api/audit` | `audit.view` | System audit log history (paginated & filtered) |
| **Reports & Admin** | `GET` | `/api/user-roles` | `users.manage` | List role options (`id`, `name`) for user form |

---

## 5. Endpoint Details by Module

### 5.1 System & Authentication

#### `GET /up`
- **Description**: Built-in Laravel health check to verify the application responds.
- **Access**: Public.
- **Success Response (`200 OK`)**: Application-up HTML status page.

#### `GET /api/csrf`
- **Description & Business Behavior**: Returns the active session's CSRF token and sets the `XSRF-TOKEN` and `booknest_session` cookies.
- **Access**: Public.
- **Success Response (`200 OK`)**:
  ```json
  {
    "token": "abc123xyz..."
  }
  ```

#### `GET /api/me`
- **Description & Business Behavior**: Retrieves the currently authenticated user's profile along with the `role` relation. If not logged in, returns `{"user": null}` with status `200`.
- **Access**: Public / Optional Session.
- **Success Response (`200 OK`)**: `{"user": {...}}` or `{"user": null}`.

#### `POST /api/login`
- **Description & Business Behavior**: Authenticates using email and password (`Auth::attempt`), regenerates the session ID, records an `auth.login` audit, and returns the user with `role`. Throttled at `6` requests per minute.
- **Access**: Public.
- **Request Headers**: `X-CSRF-TOKEN: <token>`, `Content-Type: application/json`.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `email` | string | Yes | Valid email format | Account email |
| `password` | string | Yes | String | Account password |

- **Success Response (`200 OK`)**:
  ```json
  {
    "user": {
      "id": 3,
      "name": "Dimas Aditya",
      "email": "anggota@booknest.local",
      "status": "Active",
      "member_number": "MBR-00002",
      "role": { "id": 3, "name": "Member", "permissions": [] }
    }
  }
  ```
- **Error Responses**: `419` (invalid CSRF), `422` (`Email atau kata sandi tidak sesuai.`), `429` (throttled).
- **Example `curl`**:
  ```bash
  curl -s -c cookies.txt http://localhost:8089/api/csrf
  # Extract token from JSON, then log in:
  curl -s -b cookies.txt -c cookies.txt -X POST http://localhost:8089/api/login \
    -H "Content-Type: application/json" \
    -H "X-CSRF-TOKEN: <CSRF_TOKEN>" \
    -d '{"email":"petugas@booknest.local","password":"<DEMO_PASSWORD>"}'
  ```

#### `POST /api/register`
- **Description & Business Behavior**: Self-registration for new members. Only available if the `self_registration` policy is `true` (`403` if disabled). Creates a user with the `Member` role, member number `MBR-` + 10 random uppercase characters, and status `Pending` (if `registration_approval=true`) or `Active`. Records a `member.registered` audit and logs directly into the session.
- **Access**: Public (throttled `6/min`).
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `name` | string | Yes | Max 150 characters | Full name |
| `email` | string | Yes | Email format, max 255 chars, unique in `users` | Account email |
| `phone` | string | Yes | Max 30 characters | Phone number |
| `address` | string | Yes | Max 2000 characters | Full address |
| `password` | string | Yes | Min 10 chars, must contain letters and numbers, matches `password_confirmation` | Password |
| `password_confirmation` | string | Yes | Must match `password` | Password confirmation |

- **Success Response (`201 Created`)**: `{"user": {...}}`.
- **Error Responses**: `403 Forbidden`, `422 Unprocessable Content`, `429 Too Many Requests`.

#### `POST /api/forgot-password`
- **Description & Business Behavior**: Sends a password reset link email (`${FRONTEND_URL}/reset-password?token=...&email=...`) if the email is registered. Token is valid for 60 minutes with a 60-second broker throttle. Limited to `3` requests per minute.
- **Access**: Public.
- **Request Body**: `{"email": "user@example.com"}`
- **Success Response (`200 OK`)**: `{"message": "Jika email terdaftar, tautan pemulihan telah dikirim. Periksa kotak masuk Anda."}`

#### `POST /api/reset-password`
- **Description & Business Behavior**: Resets the password using the recovery `token`, deletes all login sessions belonging to the user in the `sessions` table, and records an `auth.password_reset` audit. Limited to `6` requests per minute.
- **Access**: Public.
- **Request Body**: `email` (email), `token` (string), `password` (min 10 chars, letters+numbers, confirmed), `password_confirmation`.
- **Success Response (`200 OK`)**: `{"message": "Kata sandi berhasil diperbarui. Silakan masuk."}`
- **Error Responses**: `422 Unprocessable Content` (`Tautan tidak valid atau telah kedaluwarsa.`), `429`.

#### `POST /api/logout`
- **Description & Business Behavior**: Records an `auth.logout` audit, ends the authentication session, invalidates the session, and regenerates the CSRF token.
- **Access**: Authenticated (`auth`).
- **Success Response (`200 OK`)**: `{"message": "Anda telah keluar."}`

#### `PUT /api/profile`
- **Description & Business Behavior**: Updates the logged-in user's name, phone, address, email, or password. If changing `email` or providing a new `password`, `current_password` is required and must match the current password. Records a `profile.updated` audit.
- **Access**: Authenticated (`auth`).
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `name` | string | Yes | Max 150 characters | Full name |
| `phone` | string | Yes | Max 30 characters | Phone number |
| `address` | string | Yes | Max 2000 characters | Address |
| `email` | string | Yes | Valid email, max 255 chars, unique (except own user) | Email |
| `current_password` | string | Conditional | Required if `email` changes or `password` is provided | Current password |
| `password` | string | No | Min 10 chars, letters+numbers, `confirmed` | New password |
| `password_confirmation` | string | Conditional | Required if `password` is provided | New password confirmation |

- **Success Response (`200 OK`)**: `{"user": {...}}`.
- **Error Responses**: `401 Unauthorized`, `422 Unprocessable Content`.

---

### 5.2 Book Catalog & References

#### `GET /api/info`
- **Description & Business Behavior**: Retrieves a summary of public library configurations, active (`archived = false`) categories/authors/publishers lists, and total books and available (`Available`) copies counts.
- **Access**: Public.
- **Success Response (`200 OK`)**:
  ```json
  {
    "settings": { "library_name": "BookNest Library", "contact": "...", "loan_days": 14, "max_loans": 5, "..." : "..." },
    "categories": [ ... ],
    "authors": [ ... ],
    "publishers": [ ... ],
    "counts": { "books": 16, "copies": 46 }
  }
  ```

#### `GET /api/books`
- **Description & Business Behavior**: Paginated search and filtering of the book catalog. Archived books (`archived = true`) are automatically hidden unless the caller is active staff with the `catalog.manage` permission and sends `include_archived=1`.
- **Access**: Public.
- **Query Parameters**:

| Parameter | Type | Default | Description |
| :--- | :--- | :--- | :--- |
| `q` | string | - | `LIKE` search on title, ISBN, author name, or category name |
| `category` | integer | - | Filter by category ID |
| `author` | integer | - | Filter by author ID |
| `publisher` | integer | - | Filter by publisher ID |
| `year` | integer | - | Filter by publication year |
| `available` | boolean | `false` | If `true`/`1`, only show books with `Available` copies |
| `include_archived` | boolean | `false` | Show archived books (`catalog.manage` only) |
| `sort` | string | `title` | Sorting: `title`, `popular`, or `year` |
| `per_page` | integer | `12` | Items per page (`1`–`48`) |
| `page` | integer | `1` | Page number |

- **Success Response (`200 OK`)**: Laravel pagination object containing books with `authors`, `categories`, `publisher` relations, plus `copies_count` and `available_count`.

#### `GET /api/books/{book}`
- **Description & Business Behavior**: Retrieves full book details including `authors`, `categories`, `publisher`, aggregated `copy_statuses`, and `copies` list. Public/member users only receive copy columns `id, inventory_code, status, shelf`, while staff with `inventory.manage` permission receive all columns including `acquired_at`, `source`, `price`, `condition`.
- **Access**: Public (archived books return `404` except for `catalog.manage`).
- **Success Response (`200 OK`)**: `Book` object.

#### `POST /api/books` & `PUT /api/books/{book}`
- **Description & Business Behavior**: Transactionally creates a new book (`POST`) or updates a book (`PUT`). Ensures the selected publisher, all authors, and all categories are not `archived`. Syncs many-to-many `authors` and `categories` relations, and records a `book.saved` audit.
- **Access**: Active staff with `catalog.manage` permission.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `title` | string | Yes | Max 255 characters | Book title |
| `isbn` | string | No | Max 30 chars, unique in `books` table | ISBN number |
| `synopsis` | string | Yes | Max 10,000 characters | Book synopsis |
| `publisher_id` | integer | Yes | Must exist in `publishers` & not `archived` | Publisher ID |
| `year` | integer | Yes | `1000`–`2200` | Publication year |
| `language` | string | Yes | Max 60 characters | Book language |
| `pages` | integer | Yes | `1`–`100000` | Page count |
| `cover_url` | string | No | `http`/`https` URL, max 1000 characters | Optional cover URL |
| `cover_color` | string | Yes | Color hex `^#[0-9a-fA-F]{6}$` | Fallback cover color |
| `author_ids` | integer[] | Yes | Array min 1 item, valid IDs & not `archived` | List of author IDs |
| `category_ids` | integer[] | Yes | Array min 1 item, valid IDs & not `archived` | List of category IDs |
| `archived` | boolean | No | Boolean | Book archive status |

- **Success Response (`201 Created` / `200 OK`)**: `Book` object with `authors`, `categories`, `publisher` relations.
- **Error Responses**: `401`, `403`, `404`, `422`.

#### `GET /api/references/{type}`, `POST /api/references/{type}`, `PUT /api/references/{type}/{id}`
- **Description & Business Behavior**: Manages master reference data for `authors`, `categories`, or `publishers`. Validation normalizes extra whitespace and rejects case-insensitive duplicate names. Records a `reference.saved` audit.
- **Access**: Active staff with `catalog.manage` permission.
- **Path Parameters**: `type` (`authors`, `categories`, or `publishers`; other values -> `404`), `id` (integer, for `PUT`).
- **Request Body (`POST`/`PUT`)**: `name` (string, required, max 150 chars, unique), `archived` (boolean, required).
- **Success Response (`200 OK` / `201 Created`)**: Array of reference objects (`GET`) or reference model object (`POST`/`PUT`).

---

### 5.3 Copy Inventory

#### `GET /api/copies`
- **Description & Business Behavior**: Retrieves a paginated list of book copies (20 per page) with search and status filters.
- **Access**: Active staff with `inventory.manage` permission.
- **Query Parameters**: `q` (inventory code or book title), `status` (`Available`/`Reserved`/`Borrowed`/`Maintenance`/`Damaged`/`Lost`/`Archived`), `book_id` (book ID), `page`.
- **Success Response (`200 OK`)**: Laravel pagination object containing `BookCopy` with `book` relation.

#### `GET /api/copies/{copy}`
- **Description & Business Behavior**: Details of a single copy along with `book` and `events` (`InventoryEvent`) history.
- **Access**: Active staff with `inventory.manage` permission.
- **Success Response (`200 OK`)**: `BookCopy` object.

#### `POST /api/copies`
- **Description & Business Behavior**: Adds up to **100 copies** at once for a single book (rejected if the book is `archived`). Each copy immediately records an initial `InventoryEvent` `"Inventaris baru"`.
- **Access**: Active staff with `inventory.manage` permission.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `book_id` | integer | Yes | ID in `books` (not `archived`) | Parent book ID |
| `codes` | string[] | Yes | 1–100 unique codes, max 60 chars, not yet in `book_copies` | List of inventory codes |
| `shelf` | string | Yes | Max 100 characters | Shelf location |
| `condition` | string | Yes | Max 100 characters | Initial physical condition |
| `acquired_at` | date | Yes | Valid date format | Acquisition date |
| `source` | string | No | Max 255 characters | Procurement source |
| `price` | integer | Yes | `0`–`1000000000` | Acquisition price value |

- **Success Response (`200 OK`)**: Array of newly created `BookCopy` objects.

#### `PUT /api/copies/{copy}`
- **Description & Business Behavior**: Updates a copy's status, shelf, or condition. Rejected (`422`) if the copy is currently `Borrowed`, `Reserved`, or tied to an active `LoanItem`. If status changes to `Available`, automatically triggers `allocate()` for that book's reservation queue.
- **Access**: Active staff with `inventory.manage` permission.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `status` | string | Yes | `"Available"`, `"Maintenance"`, `"Damaged"`, `"Lost"`, `"Archived"` | New copy status |
| `shelf` | string | Yes | Max 100 characters | Shelf location |
| `condition` | string | Yes | Max 100 characters | Physical condition |
| `reason` | string | Yes | Max 2000 characters | Reason for change for inventory log |

- **Success Response (`200 OK`)**: Updated `BookCopy` object.

---

### 5.4 Circulation (Reservations, Loans, Returns & Renewals)

#### `GET /api/reservations`
- **Description & Business Behavior**: Retrieves a paginated list of reservations (20/page). Members only see their own reservations; staff with `reservations.manage` see all. Each `Queued` row includes a dynamic `queue_position` attribute.
- **Access**: Authenticated (`Member` for own, or staff `reservations.manage`).
- **Query Parameters**: `status` (`Pending`, `Queued`, `Ready`, `Fulfilled`, `Cancelled`, `Expired`), `page`.
- **Success Response (`200 OK`)**: Laravel pagination object containing `Reservation` with `book`, `copy`, `user`.

#### `POST /api/reservations`
- **Description & Business Behavior**: Atomically creates a reservation for a book. Validates: member account is `Active`, no unpaid fines if `block_unpaid=true`, book is not `archived`, active loans `< max_loans`, active reservations `< max_reservations`, no existing active reservation or active loan for the same book. If `reservation_approval=false`, status immediately becomes `Queued` and the system attempts to allocate an `Available` copy (`Ready` for `pickup_hours` hours).
- **Access**: Authenticated (active `Member`).
- **Request Body**: `{"book_id": 1}`
- **Success Response (`201 Created`)**: `Reservation` object.
- **Error Responses**: `422 Unprocessable Content`.

#### `POST /api/reservations/{reservation}/action`
- **Description & Business Behavior**: Processes a reservation:
  - `approve` (staff `reservations.manage` only): changes `Pending` to `Queued` and triggers `allocate()`.
  - `cancel` (owner or staff `reservations.manage`): cancels the reservation (`Pending`/`Queued`/`Ready`). Staff must provide `reason`. If an active loan request already exists for that copy, it must be cancelled via the loan first. Returns the copy to `Available` and triggers allocation for the next in queue.
- **Access**: Reservation owner (`cancel` only) or Staff (`reservations.manage`).
- **Request Body**: `action` (`"approve"` | `"cancel"`, required), `reason` (string max 2000 chars, required if staff performs `cancel`).
- **Success Response (`200 OK`)**: Updated `Reservation` object.

#### `GET /api/loans`
- **Description & Business Behavior**: Paginated list of loans (20/page). Members only see their own loans; staff `loans.manage` see all loans.
- **Access**: Authenticated (`Member` or staff `loans.manage`).
- **Query Parameters**: `status` (`Pending`, `Active`, `Overdue`, `Returned`, `Cancelled`), `q` (search loan number `PJM-...` or copy inventory code), `page`.
- **Success Response (`200 OK`)**: Laravel pagination object containing `Loan` with `user`, `items.copy.book`, `items.renewals`.

#### `POST /api/loans`
- **Description & Business Behavior**: Creates a loan transaction (`PJM-YYMMDD-xxxxxxxx`) along with its items.
  - When called by a **Member**: only allowed if `self_loan=true`. `user_id` is ignored and automatically uses the logged-in user. If `loan_approval=true`, status is `Pending` (copies are held as `Reserved`); if `false`, immediately `Active` with `due_date = today + loan_days`.
  - When called by **Staff (`loans.manage`)**: `user_id` is required; loan immediately becomes `Active` and `Borrowed` with staff `actor_id`.
  - If a copy is `Reserved`, it can only be borrowed by the member holding the `Ready` reservation for that copy (and the reservation becomes `Fulfilled` when the loan becomes `Active`).
- **Access**: Authenticated (`Member` if `self_loan=true`, or Staff `loans.manage`).
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `user_id` | integer | Conditional | Required if called by Staff, optional/ignored if Member | Borrowing member's ID |
| `copy_ids` | integer[] | Yes | Array of 1–50 unique IDs existing in `book_copies` | List of copy IDs |

- **Success Response (`201 Created`)**: `Loan` object with `items.copy.book` and `user`.
- **Error Responses**: `403 Forbidden`, `422 Unprocessable Content`.
- **Example `curl`**:
  ```bash
  curl -s -b cookies.txt -X POST http://localhost:8089/api/loans \
    -H "Content-Type: application/json" \
    -H "X-CSRF-TOKEN: <CSRF_TOKEN>" \
    -d '{"user_id":3,"copy_ids":[5,8]}'
  ```

#### `GET /api/loans/{loan}`
- **Description & Business Behavior**: Loan details including items, books, and renewal history.
- **Access**: Loan owner or Staff `loans.manage`.
- **Success Response (`200 OK`)**: `Loan` object.

#### `POST /api/loans/{loan}/action`
- **Description & Business Behavior**: Approves (`approve`, staff `loans.manage` only) or cancels (`cancel`, owner or staff) a `Pending` loan request. On `approve`, copies become `Borrowed` and `due_date` is calculated from the `loan.policy.loan_days` snapshot. On `cancel`, allocations are released and returned to `Available` (or remain `Reserved` if originated from a `Ready` reservation).
- **Access**: Owner (`cancel`) or Staff `loans.manage`.
- **Request Body**: `action` (`"approve"` | `"cancel"`, required), `reason` (string max 2000 chars, required if staff `cancel`).
- **Success Response (`200 OK`)**: Updated `Loan` object.

#### `POST /api/loans/{loan}/returns`
- **Description & Business Behavior**: Records the return of partial or all items on an `Active`/`Overdue` loan.
  - Automatically calculates late fines based on `loan.policy` (`fine_per_day`, `count_weekends`, `holidays`, `fine_rounding`) and creates a `Late` `Fine` record if > 0.
  - If condition is not `Good` (`Damaged`, `Lost`, `Maintenance`), `reason` is required; the system automatically creates a `BookIncident` and (if `fee > 0`) creates an additional `Fine` matching the damage/loss type.
  - Rejects all `Pending` renewal requests on those items, triggers `allocate()` if copies return to `Available`, and changes `Loan` status to `Returned` if all items are returned.
- **Access**: Active staff with `loans.manage` permission.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `items` | array | Yes | Min 1 element | List of returned items |
| `items.*.item_id` | integer | Yes | Unique, valid in `loan_items` belonging to this loan | `LoanItem` ID |
| `items.*.condition` | string | Yes | `"Good"`, `"Damaged"`, `"Lost"`, `"Maintenance"` | Book condition upon return |
| `items.*.reason` | string | Conditional | Required if `condition != "Good"`, max 2000 chars | Explanation of damage/loss |
| `items.*.fee` | integer | No | `0`–`1000000000` | Damage/loss fine amount |

- **Success Response (`200 OK`)**: Updated `Loan` object with `items.copy.book` and `user`.

#### `POST /api/loan-items/{item}/renew`
- **Description & Business Behavior**: Requests a due-date renewal for a single `LoanItem`. Requirements: account is `Active`, no unpaid fines if `block_unpaid=true`, item is still actively borrowed, not past `due_date` (not overdue), `renewal_count < max_renewals`, no active reservation by another member for that book title, and no `Pending` renewal request. If `renewal_approval=false`, the renewal is automatically approved immediately.
- **Access**: Loan owner or Staff `loans.manage`.
- **Success Response (`201 Created` / `200 OK`)**: `Renewal` object.

#### `GET /api/renewals`
- **Description & Business Behavior**: Paginated list of all renewal requests (20/page), including `item.copy.book` and `item.loan.user`.
- **Access**: Active staff with `loans.manage` permission.
- **Success Response (`200 OK`)**: Laravel pagination object containing `Renewal`.

#### `POST /api/renewals/{renewal}/action`
- **Description & Business Behavior**: Approves (`approve`) or rejects (`reject`) a `Pending` renewal request. If approved, `due_date` is extended by `loan.policy.renewal_days` and `renewal_count` increments by 1. If rejected, `reason` is required.
- **Access**: Active staff with `loans.manage` permission.
- **Request Body**: `action` (`"approve"` | `"reject"`, required), `reason` (string max 2000 chars, required if `reject`).
- **Success Response (`200 OK`)**: Updated `Renewal` object.

---

### 5.5 Fines, Payments & Notifications

#### `GET /api/fines`
- **Description & Business Behavior**: Retrieves a paginated list of fines (20/page) with `payments` and `user`. Members only see their own fines; staff `fines.manage` see all.
- **Access**: Authenticated (`Member` or staff `fines.manage`).
- **Query Parameters**: `status` (`Unpaid`, `Partially Paid`, `Paid`, `Waived`), `page`.
- **Success Response (`200 OK`)**: Laravel pagination object containing `Fine`.

#### `POST /api/fines/{fine}/payments`
- **Description & Business Behavior**: Atomically records a fine payment. Rejects if the fine is already `Paid`/`Waived`, amount exceeds remaining balance (`amount - paid`), or a partial payment is made when `partial_payments=false`. After payment, triggers `allocateForUser()` if the member is now fine-free.
- **Access**: Active staff with `fines.manage` permission.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `amount` | integer | Yes | `1`–`1000000000` (<= remaining fine balance) | Payment amount (IDR) |
| `method` | string | Yes | `"Cash"`, `"Transfer"`, `"Other"` | Payment method |
| `paid_at` | date | Yes | Valid date, `<= today` (library timezone) | Payment date |
| `reference` | string | No | Max 255 characters | Reference/receipt number |

- **Success Response (`200 OK`)**: `Fine` object with `payments`.

#### `POST /api/fines/{fine}/waive`
- **Description & Business Behavior**: Waives the remaining fine (`status: "Waived"`), records a `fine.waived` audit, sends a notification to the member, and triggers reservation queue allocation for that member.
- **Access**: Active staff with `fines.waive` permission.
- **Request Body**: `{"reason": "Library fine waiver policy"}` (`reason` required, max 2000 chars).
- **Success Response (`200 OK`)**: Updated `Fine` object.

#### `GET /api/notifications`
- **Description & Business Behavior**: Paginated list of in-app notifications belonging to the current user (20/page, newest first).
- **Access**: Authenticated (`auth`).
- **Success Response (`200 OK`)**: Laravel pagination object containing `AppNotification`.

#### `PATCH /api/notifications/{notification}`
- **Description & Business Behavior**: Populates `read_at` on a single notification belonging to the current user.
- **Access**: Authenticated (`auth`, must be notification owner -> `403` otherwise).
- **Success Response (`200 OK`)**: Updated `AppNotification` object.

---

### 5.6 Member, User & Book Incident Management

#### `GET /api/users`
- **Description & Business Behavior**: Paginated list of users (30/page). Staff without `users.manage` permission (or if query `members_only=1`) can only view users with the `Member` role.
- **Access**: Active staff with `members.manage` permission.
- **Query Parameters**: `q` (search name, email, `member_number`, or phone), `status` (`Pending`, `Active`, `Suspended`, `Expired`, `Rejected`), `members_only` (`1`/`true`), `page`.
- **Success Response (`200 OK`)**: Laravel pagination object containing `User` with `role`.

#### `GET /api/users/{user}`
- **Description & Business Behavior**: Retrieves user profile along with full `loans`, `reservations`, and `fines` history. Accessing non-`Member` users requires the `users.manage` permission.
- **Access**: Active staff (`members.manage` for Members; + `users.manage` for non-Members).
- **Success Response (`200 OK`)**: `{"user": {...}, "loans": [...], "reservations": [...], "fines": [...]}`.

#### `POST /api/users` & `PUT /api/users/{user}`
- **Description & Business Behavior**: Creates (`POST`) or updates (`PUT`) a member/staff account along with a change reason (`reason`).
  - Modifiers without `users.manage` can only create/update `Member` users, and `role_id` is forced to `Member`.
  - Prevents disabling/changing one's own account role, deleting the last active Admin, or changing the role of a `Member` who still has active loans/reservations/fines.
  - Records a `user.saved` audit and sends a status change notification.
- **Access**: Active staff (`members.manage` or `users.manage`).
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `name` | string | Yes | Max 150 characters | Full name |
| `email` | string | Yes | Valid email, max 255 chars, unique | Email address |
| `phone` | string | Yes | Max 30 characters | Phone number |
| `address` | string | Yes | Max 2000 characters | Address |
| `status` | string | Yes | `"Pending"`, `"Active"`, `"Suspended"`, `"Expired"`, `"Rejected"` | Account status |
| `role_id` | integer | No | Valid ID in `roles` (ignored without `users.manage`) | User role |
| `password` | string | Conditional | Required on `POST`, optional on `PUT`; min 10 chars letters+numbers | Password |
| `reason` | string | Yes | Max 2000 characters | Action note/reason |

- **Success Response (`201 Created` / `200 OK`)**: `User` object with `role`.

#### `GET /api/incidents`
- **Description & Business Behavior**: Paginated list of book damage/loss/maintenance incident cases (20/page).
- **Access**: Active staff with `incidents.manage` permission.
- **Success Response (`200 OK`)**: Laravel pagination object containing `BookIncident` with `copy.book`.

#### `POST /api/incidents` & `PUT /api/incidents/{incident}`
- **Description & Business Behavior**: Records a new incident case (`POST`) or resolves/updates an incident (`PUT`).
  - Ensures the copy is not currently `Borrowed`/`Reserved` or in an active `LoanItem`.
  - If `status === "Resolved"`, `resolution` is required. If `status === "Open"`, `copy_status` cannot be `"Available"`.
  - Fines (`fee > 0`) can only be created when recording a new case (`POST`) and require a responsible `user_id`.
  - Updates copy status and records `InventoryEvent` + `AuditLog` (`incident.saved`).
- **Access**: Active staff with `incidents.manage` permission.
- **Request Body**:

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `book_copy_id` | integer | Yes | ID in `book_copies` (cannot change on `PUT`) | Copy ID |
| `type` | string | Yes | `"Damaged"`, `"Lost"`, `"Maintenance"` | Incident type |
| `description` | string | Yes | Max 4000 characters | Incident chronology/description |
| `occurred_at` | date | Yes | Valid date `<= today` | Incident date |
| `user_id` | integer | Conditional | Required if `fee > 0`, valid ID in `users` | Responsible member |
| `documentation_url` | string | No | `http`/`https` URL, max 1000 chars | Documentation evidence link |
| `status` | string | Yes | `"Open"`, `"Resolved"` | Handling status |
| `resolution` | string | Conditional | Required if `status == "Resolved"`, max 4000 chars | Resolution notes |
| `copy_status` | string | Yes | `"Available"`, `"Damaged"`, `"Lost"`, `"Maintenance"`, `"Archived"` | New copy status |
| `fee` | integer | No | `0`–`1000000000` (`POST` only) | Charged fine |

- **Success Response (`201 Created` / `200 OK`)**: `BookIncident` object with `copy.book`.

---

### 5.7 Dashboard, Reports & System Administration

#### `GET /api/dashboard`
- **Description & Business Behavior**: Provides a role-based metrics summary:
  - **Member**: active/pending/overdue loan counts, active reservations, total fine balance, unread notifications, 6 nearest due items, active reservation list with `queue_position`, personal borrowing trends, personal popular books, and 6 latest notifications.
  - **Active Staff**: all global library statistics (`books`, `copies`, `active_members`, `returned_today`, `copy_statuses`), global due items, trends, global popular books, and 6 latest audit logs.
- **Access**: Authenticated (`auth`; staff must have `Active` status).
- **Query Parameters**: `from` (`Y-m-d`, default 29 days ago), `to` (`Y-m-d`, default today, `>= from`), `group` (`day` | `month` | `year`, default `day`).
- **Success Response (`200 OK`)**: Dashboard summary JSON.

#### `GET /api/reports`
- **Description & Business Behavior**: Generates operational reports or downloads a CSV export (`export=1`, with CSV formula injection protection and UTF-8 BOM). CSV export requires the additional `reports.export` permission and records a `report.exported` audit.
- **Access**: Active staff (`reports.view`; plus `reports.export` if `export=1`).
- **Query Parameters**:

| Parameter | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `type` | string | Yes | `"collection"`, `"loans"`, `"members"`, `"fines"`, `"payments"` | Report type |
| `from` | date | No | `Y-m-d` (default 29 days ago) | Period start date |
| `to` | date | No | `Y-m-d` (`>= from`, default today) | Period end date |
| `category` | integer | No | Category ID (`collection` only) | Category filter |
| `publisher` | integer | No | Publisher ID (`collection` only) | Publisher filter |
| `status` | string | No | Exact match filter on result `Status` column | Row status filter |
| `export` | boolean | No | `1` / `true` to download `booknest-<type>.csv` | CSV export mode |

- **Success Response (`200 OK`)**: `{"rows": [...], "total": 16, "period": {"from": "...", "to": "..."}}` or CSV download stream.

#### `GET /api/settings` & `PUT /api/settings`
- **Description & Business Behavior**: Reads or updates the 28 library policy configuration fields (`library_settings` id `1`). Records a `settings.updated` audit.
- **Access**: Active staff with `settings.manage` permission.
- **Request Body (`PUT`)**: All 28 fields must be sent:
  - String & Array: `library_name` (max 150), `contact` (max 255), `address` (max 1000), `timezone` (valid PHP timezone), `date_format` (`d/m/Y` | `d M Y` | `Y-m-d`), `holidays` (`array` max 366 items formatted `Y-m-d`).
  - Boolean: `self_registration`, `registration_approval`, `self_loan`, `loan_approval`, `reservation_approval`, `renewal_approval`, `count_weekends`, `block_unpaid`, `partial_payments`, `notifications_enabled`.
  - Integer (min 0 or 1 per field): `max_loans` (`1–50`), `loan_days` (`1–365`), `max_renewals` (`0–20`), `renewal_days` (`1–365`), `max_reservations` (`1–50`), `pickup_hours` (`1–720`), `fine_per_day` (`0–10000000`), `fine_rounding` (`1–100000`), `reminder_days` (`0–30`), `reminder_frequency_days` (`1–30`), `damage_fee` (`0–1000000000`), `lost_fee` (`0–1000000000`).
- **Success Response (`200 OK`)**: Object containing all policy configurations.

#### `GET /api/roles` & `PUT /api/roles/{role}`
- **Description & Business Behavior**: Retrieves the list of roles along with valid `PERMISSIONS` (`GET`), or updates a role's `permissions` array (`PUT`). Changes to the `Admin` role and adding permissions to `Member` are rejected (`422`). Records a `role.updated` audit.
- **Access**: Active staff with `roles.manage` permission.
- **Request Body (`PUT`)**: `{"permissions": ["catalog.manage", "inventory.manage", ...]}`
- **Success Response (`200 OK`)**: `{"roles": [...], "permissions": [...]}` (`GET`) or `Role` object (`PUT`).

#### `GET /api/audit`
- **Description & Business Behavior**: Retrieves paginated system audit log history (30/page, newest ID first) with `actor` relation.
- **Access**: Active staff with `audit.view` permission.
- **Query Parameters**: `q` (`LIKE` filter on `action` column), `page`.
- **Success Response (`200 OK`)**: Laravel pagination object containing `AuditLog`.

#### `GET /api/user-roles`
- **Description & Business Behavior**: Retrieves a concise list of all roles (`id`, `name`) for user management dropdowns.
- **Access**: Active staff with `users.manage` permission.
- **Success Response (`200 OK`)**: Array `[{"id": 1, "name": "Admin"}, ...]`.

---

## 6. Real-Time / WebSocket / SSE / Webhooks

BookNest **does not implement WebSockets, Server-Sent Events (SSE), or Webhooks**. All API communication endpoints use standard **HTTP REST**. Periodic status updates (reservation expiration, `Overdue` status, and due-date reminder notification generation) are executed by a background scheduler via the Artisan command `library:tick` every 1 minute.

---

## 7. Rate Limiting, Security & Operational Notes

### 7.1 Rate Limiting
Applied to public authentication endpoints using Laravel Throttle Middleware:
- `POST /api/login`: **6 requests / minute**
- `POST /api/register`: **6 requests / minute**
- `POST /api/reset-password`: **6 requests / minute**
- `POST /api/forgot-password`: **3 requests / minute**

### 7.2 Concurrency & Data Integrity
- **Deterministic Pessimistic Locking**: All inventory/circulation-mutating operations are wrapped in `Circulation::atomic()`, which runs a DB transaction (`3` deadlock retries) and acquires a row lock `LibrarySetting::whereKey(1)->lockForUpdate()` first to prevent book allocation race conditions.
- **Database Unique Guard**: The `loan_items.active_copy_id` column has a `UNIQUE` constraint at the database schema level, making it mathematically impossible for one physical copy to be loaned out twice simultaneously.

### 7.3 Upload, Export & Pagination Limits
- **File Uploads**: There is no binary file upload endpoint in the BookNest API (`cover_url` and `documentation_url` are `http`/`https` URL links up to 1000 characters).
- **CSV Export**: Includes UTF-8 BOM (`\xEF\xBB\xBF`) and spreadsheet formula sanitization (values starting with `=`, `+`, `@`, `-`, `\t`, `\r` are prefixed with a single quote `'`).
- **Default Pagination**:
  - `GET /api/books`: default `12`, max `48` per page (`per_page`).
  - `GET /api/copies`, `/reservations`, `/loans`, `/renewals`, `/fines`, `/notifications`, `/incidents`: fixed at `20` per page.
  - `GET /api/users`, `/audit`: fixed at `30` per page.
