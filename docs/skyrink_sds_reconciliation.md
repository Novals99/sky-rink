# SKY RINK — SDS, ERD, Architecture & Data Dictionary Reconciliation (F-36)

**Document Version:** Reconciliation Revision 3.0 (P3 — 2026-12-24)  
**Source Baseline:** `docs-references/Kelompok5_IceSkating_SDS_APSI_2026 (2).pdf` (SRS v1.0 Baseline 21 Okt 2026; SDS Revisi 2, 10–22 Des 2026)  
**Database Evidence:** Live MySQL `8.0.30` schema `skyrink_db` (21 application tables + `migrations`, InnoDB, `utf8mb4_unicode_ci`)  
**Note on Editable Source:** Because the original SDS exists only as a PDF (`.pdf`, no `.docx`/`.drawio` source in repository), this file serves as the authoritative editable reconciliation addendum preserving the original baseline history without altering the PDF.

---

## 1. Revision History

| Revision | Date | Summary |
|---|---|---|
| Baseline 1.0 | 2026-10-21 | Original SRS Kelompok 5 (FR-01–FR-09, NFR-01–NFR-05; School Skating out of scope). |
| SDS Rev 1–2 | 2026-12-02 to 2026-12-22 | Added FR-09 (Manager user management), explicit locker scope (FR-03), updated UC/ERD/Class/Sequence diagrams (DM-01–DM-13). |
| **P3 Reconciliation 3.0** | **2026-12-24** | Formally records Decision B (FR-09 Manager–Owner separation of duties), documents all 8 justified schema extensions alongside DM-01–DM-13, provides exact 21-table Data Dictionary from live `skyrink_db`, updates Class & Architecture diagrams to reflect `ArenaService`, `QrCodeService`, `ArenaRepository`, and `ExpireReservations`. |

---

## 2. Formal Requirement Deviation Record: FR-09 / UC-12 (Approved Decision B)

| Field | Detail |
|---|---|
| **Original SDS Requirement (FR-09 / UC-12)** | *"Sistem memungkinkan Manager mengelola akun pengguna, termasuk melihat, menambahkan, mengubah, dan menonaktifkan akun pengguna serta mengatur hak akses sesuai role yang ditetapkan."* |
| **Approved Deviation (Decision B)** | **Separation of Duties between Manager and Owner.** Manager MUST NOT list, view, edit, reset passwords for, or deactivate `Owner` accounts. |
| **Rationale** | Prevents horizontal/vertical privilege escalation where an operational Manager could take over or lock out the business Owner's monitoring account. |
| **Implemented Manager Scope** | `Manager::MANAGED_ROLES = ['Kasir', 'Rink Operator', 'SPV Operasional']`. Owner accounts (`role = 'Owner'`) are filtered out of `/manager/pengguna` and rejected server-side on all `GET`/`POST` edit, toggle-status, and reset-password endpoints. |
| **Stakeholder Sign-Off Note** | Original SDS PDF wording (`FR-09`, `UC-12`) remains preserved historically. Formal stakeholder adoption of this revision is tracked in the Remaining Issues Register. |

### Other Canonical Scope & Policy Decisions
- **Decision A (Canonical 6 Roles):** `Customer`, `Kasir`, `Rink Operator`, `SPV Operasional`, `Manager`, `Owner`. No `Front Staff` role.
- **Decision C (Responsive Verification):** Verified in real Google Chrome across 9 viewports (`320`–`1920` px) in P2.
- **Decision D (Persistent MySQL):** `skyrink_db` replaces session-based `DemoState` (removed in P3).
- **SPV Pending-Payment Policy:** Existing warning banner + mandatory acknowledgement (`ack_pending`) preserved; hard-blocking awaits stakeholder decision.
- **Out of Scope:** School Skating, native mobile apps, third-party payment gateway, mall-level business modules.

---

## 3. Reconciled Requirement & Use Case Traceability

| FR / NFR | Use Cases | Actual Implementation Components | Verified Evidence |
|---|---|---|---|
| **FR-01** | UC-01, UC-03 | `Auth`, `Customer`, `ArenaService::createOrder()`, `users`, `orders`, `order_details` | PHPUnit `AuthAndAccessTest`, `BookingAndPaymentTest`, `verify_p1.py` |
| **FR-02** | UC-02 | `Customer::jadwal()`, `ArenaRepository::getSessionsForDate()`, `skating_sessions`, `session_slots` | `verify_p1.py` (5-way final-quota race `1/5`), `verify_p2_chrome.py` |
| **FR-03** | UC-04, UC-05 | `Customer::pesan()`, `ArenaService::createOrder()`, `shoes`, `skating_aids`, `order_services`, `lockers`, `locker_rentals`, `accessories`, `order_accessories` | PHPUnit `BookingAndPaymentTest`, `InventoryAndQrTest` |
| **FR-04** | UC-06 | `Kasir::confirmPayment()`, `Customer::printTicket()`, `QrCodeService`, `payments`, `tickets`, `tickets/print.php` | PHPUnit, `verify_p1.py` (independent QR decode, zero PII), P2 Chrome print media |
| **FR-05** | UC-07 | `Kasir::walkin()`, `Kasir::processWalkin()`, `ArenaService::createOrder()` / `confirmOrderPayment()` | PHPUnit `BookingAndPaymentTest`, `verify_p1.py` |
| **FR-06** | UC-08, UC-09 | `RinkOperator::validasi()` / `sepatu()`, `ArenaService::validateTicket()` / `borrowShoe()` / `returnShoe()`, `shoe_rentals` | PHPUnit `InventoryAndQrTest`, `verify_p1.py` (5-way QR race `1/5`) |
| **FR-07** | UC-11, UC-13, UC-14 | `Manager::jadwal()` / `harga()` / `inventaris()`, `ticket_prices`, `session_slots`, inventory tables | `verify_p2_chrome.py` (keyboard rows), `verify_p1.py` |
| **FR-08** | UC-10, UC-15, UC-16 | `SpvOperasional`, `Manager::laporan()`, `Owner::laporan()`, `shift_verifications`, `report_verifications` | PHPUnit `ReportingAndExpiryTest`, P2 Chrome Owner filter screenshots |
| **FR-09*** | UC-12* | `Manager::pengguna*()` (*Decision B: Owner accounts protected*), `password_reset_tokens`, `audit_logs` | PHPUnit `AuthAndAccessTest`, `verify_p0.py`, `verify_p1.py` |
| **NFR-01** | Performance | Localized vendor assets, WebP + `152×152` thumb, indexed MySQL schema (`LCP 340–616 ms` local) | `sky_rink_p2_verification_report.md` |
| **NFR-02** | Security | Argon2id, CSRF, strict CSP (`script-src-attr 'none'`, `style-src-attr 'none'`), login throttling (10/min), RBAC, IDOR checks, `audit_logs` | PHPUnit, `verify_p0.py`, `verify_p1.py`, `verify_p2_chrome.py` |
| **NFR-03** | Usability & A11y | WCAG 2.2 AA contrast (`5.66:1`–`14.64:1`), skip link, labels, keyboard rows, branded Indonesian 404/500 | `verify_p2_chrome.py`, `verify_p3_runtime.py` |
| **NFR-04** | Reliability | InnoDB ACID transactions, `FOR UPDATE` row locking, `code_sequences`, `ExpireReservations` CLI | PHPUnit, `verify_p1.py` (concurrency + idempotent expiry) |
| **NFR-05** | Compatibility | Responsive across `320`–`1920` px (189 Chrome checks, 0 overflow), zero external CDNs | `verify_p2_chrome.py` |

---

## 4. Reconciled Entity Relationship Diagram (ERD)

Core entities **DM-01–DM-13** plus **8 justified implementation extensions** (exact FK relationships from `INFORMATION_SCHEMA.KEY_COLUMN_USAGE`):

```mermaid
erDiagram
    users ||--o{ orders : "places (user_id)"
    users ||--o{ orders : "creates (created_by)"
    users ||--o{ orders : "cancels (cancelled_by)"
    users ||--o{ payments : "confirms (confirmed_by)"
    users ||--o{ tickets : "validates (validated_by)"
    users ||--o{ shoe_rentals : "handles (operator_id)"
    users ||--o{ ticket_prices : "updates (updated_by)"
    users ||--o{ shift_verifications : "verifies (verified_by)"
    users ||--o{ report_verifications : "verifies (verified_by)"
    users ||--o{ password_reset_tokens : "owns (user_id)"
    users ||--o{ password_reset_tokens : "issues (created_by)"
    users ||--o{ audit_logs : "acts (actor_user_id)"

    skating_sessions ||--o{ session_slots : "schedules by date"
    skating_sessions ||--o{ order_details : "booked session"
    session_slots ||--o{ order_details : "reserves quota"
    ticket_prices ||--o{ order_details : "locks tariff"

    orders ||--o{ order_details : "contains"
    orders ||--|| payments : "settled by"
    orders ||--o{ order_services : "adds aids"
    orders ||--o{ locker_rentals : "rents lockers"
    orders ||--o{ order_accessories : "buys consumables"

    order_details ||--o{ tickets : "issues per-ticket QR"
    order_details ||--o{ order_services : "per-ticket aid"
    order_details ||--o{ locker_rentals : "per-ticket locker"

    skating_aids ||--o{ order_services : "allocated"
    lockers ||--o{ locker_rentals : "allocated"
    accessories ||--o{ order_accessories : "sold"

    shoes ||--o{ shoe_rentals : "borrowed/returned"
    tickets ||--o{ shoe_rentals : "links rental"

    code_sequences {
        varchar seq_key PK
        int current_val
        datetime updated_at
    }
```

### Justification for Every Schema Extension Beyond DM-01–DM-13
1. **`session_slots`:** Prevents mixing historical/future dates inside a single `skating_sessions.filled` counter (required for date-scoped FR-02 quota).
2. **`accessories` & `order_accessories`:** Supports consumable/sold items (Sarung Tangan, Kaos Kaki) with DB-authoritative pricing (F-13) distinct from reusable rentals (F-14).
3. **`shift_verifications`:** Stores date- and shift-scoped SPV verification status, immutable snapshots, and pending-payment acknowledgement audit (F-17).
4. **`report_verifications`:** Stores period-scoped Manager report verification status visible read-only to Owner (F-22 / UC-15–16).
5. **`password_reset_tokens`:** Replaces insecure static password resets with hashed single-use expiring tokens (FR-09 / Decision B).
6. **`audit_logs`:** Security and operational accountability trail for logins, role changes, payments, QR redemptions, inventory updates, and verifications (NFR-02).
7. **`code_sequences`:** Atomic `LAST_INSERT_ID()` counter eliminating `count()+1` race collisions on `ORD`/`PAY`/`TKT`/`RNT` codes (F-27).

---

## 5. Reconciled Class & Architecture Diagrams

### 5.1 Application Layer Architecture (Mapped to SDS CMP-01–CMP-12)

```mermaid
flowchart LR
    subgraph Client["DEP-01: Client Browser"]
        UI["CMP-01: Views + Localized Assets
(Bootstrap 5.3.3, Icons, Chart.js, WebP)"]
    end

    subgraph Server["DEP-02: PHP 8.4 / CodeIgniter 4.7.7"]
        Filter["RoleFilter + Global CSRF + Strict CSP"]
        Ctrl["CMP-02: Controllers
(Auth, Customer, Kasir, RinkOperator,
SpvOperasional, Manager, Owner)"]
        Svc["CMP-03–CMP-10: Domain Services
(ArenaService, QrCodeService,
ExpireReservations CLI)"]
        Repo["CMP-11: ArenaRepository + 20 CI4 Models"]
    end

    subgraph DB["DEP-03: MySQL 8.0.30 (skyrink_db)"]
        Tables["CMP-12: 21 InnoDB Tables
(DM-01–DM-13 + 8 Extensions)"]
    end

    UI -->|HTTPS + Strict CSP| Filter --> Ctrl --> Svc --> Repo -->|TCP/IP ACID + FOR UPDATE| Tables
    Ctrl --> Repo
```

### 5.2 Key Implemented Classes

```mermaid
classDiagram
    class ArenaService {
        +ALLOWED_PAYMENT_METHODS
        +RESERVATION_TTL_MINUTES
        +nextCode(prefix, dateTag) string
        +isValidDate(date) bool
        +computeSlotStatus(filled, quota, currentStatus) string
        +createOrder(input) array
        +releaseOrderResources(orderDbId, targetStatus, actorId, reason) array
        +retryOrderPayment(orderDbId, method, actorId) array
        +confirmOrderPayment(orderCode, status, kasirDbId, requireMethod) array
        +expirePendingOrders() int
        +validateTicket(inputCode, operatorId) array
        +borrowShoe(customerInfo, shoeSize, shoeCode, ticketCode, operatorId) array
        +returnShoe(rentalCode, operatorId) array
    }
    class QrCodeService {
        +svgDataUri(token, scale) string
        +pngBinary(token, scale) string
    }
    class ArenaRepository {
        +roleHomeRoute(role) string
        +getSessionsForDate(date) array
        +getTicketPriceForDate(date) array
        +getInventory() array
        +getOrders(userCode, orderCode) array
        +getTicketByCode(code) array
        +computeSummary(period) array
        +getAnalyticsData(period) array
        +getShoeRentals(onlyStatus) array
    }
    class RoleFilter {
        +before(request, arguments)
    }
    class ExpireReservations {
        +run(params)
    }
    Customer --> ArenaService
    Customer --> ArenaRepository
    Customer --> QrCodeService
    Kasir --> ArenaService
    Kasir --> ArenaRepository
    Kasir --> QrCodeService
    RinkOperator --> ArenaService
    RinkOperator --> ArenaRepository
    SpvOperasional --> ArenaService
    SpvOperasional --> ArenaRepository
    Manager --> ArenaRepository
    Owner --> ArenaRepository
    ExpireReservations --> ArenaService
```

---

## 6. Complete Data Dictionary (Generated from Live `skyrink_db`)

#### `accessories` — Extension — Consumable accessory catalog

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `accessory_code` | `varchar(20)` | NO | UNI | `NULL` |  |
| `name` | `varchar(80)` | NO |  | `NULL` |  |
| `price` | `int unsigned` | NO |  | `NULL` |  |
| `stock` | `int unsigned` | NO |  | `0` |  |
| `is_active` | `tinyint(1)` | NO |  | `1` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `audit_logs` — Extension — Security & operational audit log

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `actor_user_id` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `action` | `varchar(64)` | NO |  | `NULL` |  |
| `target_type` | `varchar(40)` | NO | MUL | `NULL` |  |
| `target_ref` | `varchar(64)` | YES |  | `NULL` |  |
| `metadata_json` | `text` | YES |  | `NULL` |  |
| `ip_address` | `varchar(45)` | YES |  | `NULL` |  |
| `created_at` | `datetime` | NO | MUL | `NULL` |  |

#### `code_sequences` — Extension — Atomic collision-free code sequences

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `seq_key` | `varchar(32)` | NO | PRI | `NULL` |  |
| `current_val` | `int unsigned` | NO |  | `0` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `locker_rentals` — DM-13 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `order_id` | `int unsigned` | NO | MUL | `NULL` | FK → `orders.id` |
| `order_detail_id` | `int unsigned` | YES | MUL | `NULL` | FK → `order_details.id` |
| `locker_id` | `int unsigned` | NO | MUL | `NULL` | FK → `lockers.id` |
| `qty` | `int unsigned` | NO |  | `1` |  |
| `unit_price` | `int unsigned` | NO |  | `NULL` |  |
| `subtotal` | `int unsigned` | NO |  | `NULL` |  |
| `started_at` | `datetime` | YES |  | `NULL` |  |
| `ended_at` | `datetime` | YES |  | `NULL` |  |
| `status` | `enum('Dipesan','Aktif','Selesai','Dibatalkan')` | NO |  | `Dipesan` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `lockers` — DM-12 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `locker_code` | `varchar(20)` | NO | UNI | `NULL` |  |
| `name` | `varchar(80)` | NO |  | `NULL` |  |
| `price` | `int unsigned` | NO |  | `NULL` |  |
| `stock` | `int unsigned` | NO |  | `0` |  |
| `allocated_count` | `int unsigned` | YES |  | `0` |  |
| `availability_status` | `enum('Tersedia','Habis','Nonaktif')` | NO |  | `Tersedia` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `migrations` — CodeIgniter 4 framework table

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | PRI | `NULL` | auto_increment |
| `version` | `varchar(255)` | NO |  | `NULL` |  |
| `class` | `varchar(255)` | NO |  | `NULL` |  |
| `group` | `varchar(255)` | NO |  | `NULL` |  |
| `namespace` | `varchar(255)` | NO |  | `NULL` |  |
| `time` | `int` | NO |  | `NULL` |  |
| `batch` | `int unsigned` | NO |  | `NULL` |  |

#### `order_accessories` — Extension — Order-accessory line items

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `order_id` | `int unsigned` | NO | MUL | `NULL` | FK → `orders.id` |
| `accessory_id` | `int unsigned` | NO | MUL | `NULL` | FK → `accessories.id` |
| `qty` | `int unsigned` | NO |  | `NULL` |  |
| `unit_price` | `int unsigned` | NO |  | `NULL` |  |
| `subtotal` | `int unsigned` | NO |  | `NULL` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `order_details` — DM-03 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `order_id` | `int unsigned` | NO | MUL | `NULL` | FK → `orders.id` |
| `skating_session_id` | `int unsigned` | NO | MUL | `NULL` | FK → `skating_sessions.id` |
| `session_slot_id` | `int unsigned` | YES | MUL | `NULL` | FK → `session_slots.id` |
| `ticket_price_id` | `int unsigned` | NO | MUL | `NULL` | FK → `ticket_prices.id` |
| `ticket_category` | `enum('Weekday','Weekend')` | NO |  | `NULL` |  |
| `qty` | `int unsigned` | NO |  | `NULL` |  |
| `unit_price` | `int unsigned` | NO |  | `NULL` |  |
| `subtotal` | `int unsigned` | NO |  | `NULL` |  |
| `requested_shoe_size` | `varchar(40)` | NO |  | `39` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `order_services` — DM-11 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `order_id` | `int unsigned` | NO | MUL | `NULL` | FK → `orders.id` |
| `order_detail_id` | `int unsigned` | YES | MUL | `NULL` | FK → `order_details.id` |
| `skating_aid_id` | `int unsigned` | NO | MUL | `NULL` | FK → `skating_aids.id` |
| `qty` | `int unsigned` | NO |  | `1` |  |
| `unit_price` | `int unsigned` | NO |  | `NULL` |  |
| `subtotal` | `int unsigned` | NO |  | `NULL` |  |
| `status` | `enum('Dipesan','Digunakan','Selesai','Dibatalkan')` | NO |  | `Dipesan` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `orders` — DM-02 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `order_code` | `varchar(32)` | NO | UNI | `NULL` |  |
| `user_id` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `customer_name` | `varchar(120)` | NO |  | `NULL` |  |
| `source` | `enum('Online','Walk-In')` | NO |  | `NULL` |  |
| `order_date` | `date` | NO | MUL | `NULL` |  |
| `shift` | `enum('Shift Pagi','Shift Siang','Shift Malam')` | NO |  | `NULL` |  |
| `total_amount` | `int unsigned` | NO |  | `0` |  |
| `status` | `enum('Pending','Lunas','Gagal','Dibatalkan')` | NO | MUL | `Pending` |  |
| `expires_at` | `datetime` | YES |  | `NULL` |  |
| `quota_reserved_at` | `datetime` | YES |  | `NULL` |  |
| `quota_released_at` | `datetime` | YES |  | `NULL` |  |
| `inventory_deducted_at` | `datetime` | YES |  | `NULL` |  |
| `inventory_restored_at` | `datetime` | YES |  | `NULL` |  |
| `cancelled_at` | `datetime` | YES |  | `NULL` |  |
| `cancelled_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `created_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `password_reset_tokens` — Extension — Hashed single-use password reset tokens

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `user_id` | `int unsigned` | NO | MUL | `NULL` | FK → `users.id` |
| `token_hash` | `char(64)` | NO | UNI | `NULL` |  |
| `expires_at` | `datetime` | NO |  | `NULL` |  |
| `used_at` | `datetime` | YES |  | `NULL` |  |
| `created_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `created_at` | `datetime` | NO |  | `NULL` |  |

#### `payments` — DM-06 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `payment_code` | `varchar(32)` | NO | UNI | `NULL` |  |
| `order_id` | `int unsigned` | NO | MUL | `NULL` | FK → `orders.id` |
| `method` | `enum('Belum dipilih','Cash','QRIS','Kartu Debit','Kartu Kredit')` | NO |  | `Belum dipilih` |  |
| `amount` | `int unsigned` | NO |  | `NULL` |  |
| `status` | `enum('Menunggu Pembayaran','Lunas','Gagal')` | NO | MUL | `Menunggu Pembayaran` |  |
| `paid_at` | `datetime` | YES |  | `NULL` |  |
| `confirmed_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `notes` | `varchar(255)` | YES |  | `NULL` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `report_verifications` — Extension — Manager period report verification

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `period` | `enum('Hari Ini','Bulan Ini','Semua Periode')` | NO | MUL | `NULL` |  |
| `period_key` | `varchar(20)` | NO |  | `NULL` |  |
| `status` | `enum('Menunggu Verifikasi','Terverifikasi')` | NO |  | `Menunggu Verifikasi` |  |
| `verified_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `verified_at` | `datetime` | YES |  | `NULL` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `session_slots` — Extension — Date-scoped session quota

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `skating_session_id` | `int unsigned` | NO | MUL | `NULL` | FK → `skating_sessions.id` |
| `slot_date` | `date` | NO | MUL | `NULL` |  |
| `quota` | `int unsigned` | NO |  | `250` |  |
| `filled` | `int unsigned` | NO |  | `0` |  |
| `status` | `enum('Tersedia','Hampir Penuh','Penuh','Sesi telah Selesai')` | NO |  | `Tersedia` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `shift_verifications` — Extension — SPV shift recap verification & snapshots

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `verification_date` | `date` | NO | MUL | `NULL` |  |
| `shift` | `enum('Shift Pagi','Shift Siang','Shift Malam')` | NO |  | `NULL` |  |
| `status` | `enum('Menunggu Verifikasi','Terverifikasi')` | NO |  | `Menunggu Verifikasi` |  |
| `tx_count_snapshot` | `int unsigned` | YES |  | `0` |  |
| `tx_total_snapshot` | `int unsigned` | YES |  | `0` |  |
| `pending_count_snapshot` | `int unsigned` | YES |  | `0` |  |
| `warning_acknowledged` | `tinyint(1)` | YES |  | `0` |  |
| `verified_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `verified_at` | `datetime` | YES |  | `NULL` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `shoe_rentals` — DM-09 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `rental_code` | `varchar(32)` | NO | UNI | `NULL` |  |
| `shoe_id` | `int unsigned` | NO | MUL | `NULL` | FK → `shoes.id` |
| `ticket_id` | `int unsigned` | YES | MUL | `NULL` | FK → `tickets.id` |
| `operator_id` | `int unsigned` | NO | MUL | `NULL` | FK → `users.id` |
| `customer_name` | `varchar(120)` | NO |  | `NULL` |  |
| `shoe_unit_code` | `varchar(40)` | YES |  | `NULL` |  |
| `borrowed_at` | `datetime` | NO |  | `NULL` |  |
| `returned_at` | `datetime` | YES |  | `NULL` |  |
| `status` | `enum('Sedang Dipinjam','Selesai Dikembalikan')` | NO |  | `Sedang Dipinjam` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `shoes` — DM-08 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `shoe_code` | `varchar(32)` | NO | UNI | `NULL` |  |
| `size` | `varchar(10)` | NO | UNI | `NULL` |  |
| `condition_status` | `enum('Baik','Perlu Perawatan','Rusak')` | NO |  | `Baik` |  |
| `total_stock` | `int unsigned` | NO |  | `0` |  |
| `borrowed_count` | `int unsigned` | NO |  | `0` |  |
| `reserved_count` | `int unsigned` | YES |  | `0` |  |
| `availability_status` | `enum('Tersedia','Habis','Perawatan')` | NO |  | `Tersedia` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `skating_aids` — DM-10 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `aid_code` | `varchar(20)` | NO | UNI | `NULL` |  |
| `name` | `varchar(80)` | NO |  | `NULL` |  |
| `description` | `varchar(255)` | YES |  | `NULL` |  |
| `price` | `int unsigned` | NO |  | `NULL` |  |
| `stock` | `int unsigned` | NO |  | `0` |  |
| `allocated_count` | `int unsigned` | YES |  | `0` |  |
| `availability_status` | `enum('Tersedia','Habis','Nonaktif')` | NO |  | `Tersedia` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `skating_sessions` — DM-04 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `session_code` | `varchar(16)` | NO | UNI | `NULL` |  |
| `name` | `varchar(60)` | NO |  | `NULL` |  |
| `start_time` | `time` | NO |  | `NULL` |  |
| `end_time` | `time` | NO |  | `NULL` |  |
| `time_label` | `varchar(50)` | NO |  | `NULL` |  |
| `default_quota` | `int unsigned` | NO |  | `250` |  |
| `shift` | `enum('Shift Pagi','Shift Siang','Shift Malam')` | NO |  | `NULL` |  |
| `is_active` | `tinyint(1)` | NO |  | `1` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `ticket_prices` — DM-05 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `category` | `enum('Weekday','Weekend')` | NO | MUL | `NULL` |  |
| `price` | `int unsigned` | NO |  | `NULL` |  |
| `effective_date` | `date` | NO |  | `NULL` |  |
| `is_active` | `tinyint(1)` | NO |  | `1` |  |
| `updated_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `tickets` — DM-07 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `ticket_code` | `varchar(32)` | NO | UNI | `NULL` |  |
| `order_detail_id` | `int unsigned` | NO | MUL | `NULL` | FK → `order_details.id` |
| `qr_token` | `varchar(64)` | NO | UNI | `NULL` |  |
| `status` | `enum('Belum Terbit','Aktif','Sudah Digunakan','Dibatalkan')` | NO | MUL | `Belum Terbit` |  |
| `issued_at` | `datetime` | YES |  | `NULL` |  |
| `validated_at` | `datetime` | YES |  | `NULL` |  |
| `validated_by` | `int unsigned` | YES | MUL | `NULL` | FK → `users.id` |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

#### `users` — DM-01 (Core)

| Column | Type | Null | Key | Default | Extra / Relationship |
|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | PRI | `NULL` | auto_increment |
| `user_code` | `varchar(20)` | NO | UNI | `NULL` |  |
| `name` | `varchar(120)` | NO |  | `NULL` |  |
| `username` | `varchar(60)` | NO | UNI | `NULL` |  |
| `email` | `varchar(160)` | NO | UNI | `NULL` |  |
| `phone` | `varchar(30)` | YES |  | `NULL` |  |
| `password_hash` | `varchar(255)` | NO |  | `NULL` |  |
| `role` | `enum('Customer','Kasir','Rink Operator','SPV Operasional','Manager','Owner')` | NO | MUL | `Customer` |  |
| `status` | `enum('Aktif','Nonaktif')` | NO |  | `Aktif` |  |
| `last_login_at` | `datetime` | YES |  | `NULL` |  |
| `created_by` | `varchar(60)` | NO |  | `Sistem` |  |
| `created_at` | `datetime` | YES |  | `NULL` |  |
| `updated_at` | `datetime` | YES |  | `NULL` |  |

