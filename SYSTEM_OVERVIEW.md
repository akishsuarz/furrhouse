# Furrhouse VCMS — System Overview
*For groupmates working on DFD, Use Case, and Activity Diagrams*
*Last updated: Sprint 3 (Front Desk module, in progress)*

## 1. User Roles

| Role | Created via | Purpose |
|---|---|---|
| **Client (Pet Owner)** | Self-registration (with email verification) OR front desk registration/walk-in | Books appointments, manages pets, views records/prescriptions, uses AI pre-consult, gets a lost-pet QR |
| **Vet** | Created by Admin | Manages medical records, vaccinations, EHR per pet |
| **Front Desk** | Created by Admin | Handles check-in, RFID/QR tag linking, billing, walk-in intake, appointment scheduling |
| **Groomer** | Created by Admin | Placeholder role — dashboard not yet built (future sprint) |
| **Admin** | Seeded / created by another Admin | Full oversight: dashboard, staff accounts, inventory, records, billing, analytics, schedule |

A special case: **Guest/Walk-in clients** are NOT users — they're pets with `is_guest = true` and no login account, created by Front Desk's "Quick Visit." They can later be upgraded to a real Client account by Front Desk without losing history.

---

## 2. Core Entities (for your ERD/DFD data stores)

- **User** — all 5 roles live in one table, differentiated by `role` column
- **Pet** — owned by a User (`owner_id`), or a guest (`is_guest`, `guest_owner_name`)
- **Appointment** — links Pet + Client + Vet, has a status lifecycle
- **MedicalRecord** — vet's diagnosis/treatment/prescription per visit
- **Vaccination** — separate from medical records, tracks due dates
- **Billing** — service/medicine fees per appointment, payment status
- **Inventory** — clinic stock, with take-stock logging (`InventoryLog`)
- **CheckIn** — every RFID scan event, logged regardless of appointment match
- **PreConsultation** — AI chatbot symptom-check submissions
- **AuditLog** — sensitive-record access tracking (e.g. prescription views)

---

## 3. Appointment Status Lifecycle (for Activity Diagrams)

```
pending → confirmed → checked_in → completed
              ↓
          cancelled
```
- Client books → `pending`
- (Confirmation step not yet automated — currently manual/skipped)
- Front desk scans RFID / matches appointment → `checked_in`
- Vet completes visit → `completed` (manually updated during EHR entry — not yet automatic)

---

## 4. Feature List by Role (for Use Case Diagrams)

### Client
- Register (self-service, with email verification) or get registered by Front Desk
- Log in / Forgot password (real email reset)
- View Dashboard (upcoming appointments, pets, vaccine due, unpaid bills)
- Book an Appointment (pet, service, date/time via calendar UI)
- Manage My Pets (add pet, view details, photo, past diseases)
- View pet's QR code (**only exists once RFID is linked by Front Desk**)
- Use AI Pre-Consultation chatbot (symptom checker, species-aware, quick FAQ answers)
- View medical records & prescriptions (prescription requires OTP verification)

### Vet
- View Dashboard (today's schedule)
- Search/view a pet's EHR (medical history)
- Add a medical record (diagnosis, treatment, prescription)
- Record a vaccination (separate from medical record)
- View a client's AI pre-consultation submission (if any) before the visit

### Front Desk
- Check patients in via RFID scan
  - If tag unrecognized → link tag to any pet (registered or guest)
- Record a Quick Visit (walk-in, no account needed)
- Create a real website account for a walk-in client (upgrades all their pets at once)
- Link RFID tag + generate QR code (only happens here, not at registration)
- Manage Billing (create bills, mark paid) — *itemized line items coming next*
- (Planned next: full client+pet registration screen with consent + RFID assignment in one flow)

### Admin
- View Dashboard (today's stats: appointments, check-ins, billing, low stock, pets)
- Manage Staff Accounts (create admin/vet/frontdesk/groomer, activate/deactivate)
- View Inventory (stock levels, add/restock, take stock, critical reorder alerts)
- View Records (searchable, click-through per-pet full history incl. guests)
- View Billing (read-only receipts across all clients + walk-ins)
- View RFID Check-In log (scan history, which pets lack tags)
- View/set Staff Schedule status (manual for now; self clock-in is future sprint)
- View Analytics (monthly patients/revenue, service breakdown, top diagnoses, species split, most-dispensed items) — exportable as CSV or branded PDF, any of the last 12 months

---

## 5. Data Flow Notes (for DFD)

- **Registered client data** and **walk-in/guest data** flow through the *same* Pet/Appointment/Billing tables — a guest is just a Pet with no linked User. This means Analytics, Records, and Billing automatically include walk-ins with zero extra logic.
- **QR codes are generated only at the moment Front Desk links an RFID tag** — not at registration. A pet with no RFID has no QR.
- **Every RFID scan is logged** (CheckIn table) whether or not it matches a booked appointment.
- **Stock withdrawals are logged** (InventoryLog) and feed the Analytics "Most Dispensed Items" report.
- **Sensitive record views are audited** (AuditLog) — e.g. viewing a prescription requires an OTP and is logged.

---

## 6. What's NOT built yet (don't diagram as existing)

- Vet/Front Desk/Groomer self-service clock-in/out (Schedule tab is admin-manual for now)
- Groomer's actual dashboard/workflow
- Itemized billing line items (currently lump-sum service/medicine/other fee)
- Full Front Desk client+pet registration screen matching the latest mockup
- Real IDEXX Interlink integration (simulated only)
