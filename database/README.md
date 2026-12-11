# WaveReserve — Database Setup (`konekta_balsa_db`)

> [!WARNING]
> **`konekta_balsa_db.sql` drops and recreates the entire database.**
> Running it on an existing database will permanently delete all data.
> Use it only for a **fresh install**. For live upgrades, run the individual migration files only.

---

## 1. Fresh Install — Import Order

You MUST import in this exact order:

| Step | File | Purpose |
|------|------|---------|
| 1 | `database/konekta_balsa_db.sql` | Creates database, all 27 tables (**DROPS existing DB first!**) |
| 2 | `database/update_business_info.sql` | Inserts official business info, adds `educational_inquiries` table |
| 3 | `database/seed.sql` | Seeds demo accounts, cottages, activities, training programs |

### Option A: XAMPP Command Line (Recommended)

```powershell
# Step 1 — Schema (drops and recreates the database)
d:\xampp\mysql\bin\mysql.exe -u root < "database/konekta_balsa_db.sql"

# Step 2 — Business info + educational_inquiries table
d:\xampp\mysql\bin\mysql.exe -u root konekta_balsa_db < "database/update_business_info.sql"

# Step 3 — Demo seed data
d:\xampp\mysql\bin\mysql.exe -u root konekta_balsa_db < "database/seed.sql"
```

### Option B: phpMyAdmin

1. Open `http://localhost/phpmyadmin`.
2. Click **Import** → select `database/konekta_balsa_db.sql` → click **Import**.
3. Select the `konekta_balsa_db` database in the left panel.
4. Click **Import** → select `database/update_business_info.sql` → click **Import**.
5. Click **Import** → select `database/seed.sql` → click **Import**.

> [!CAUTION]
> **Production deployments must not keep the seeded demo accounts.**
> Every deploy dump includes `@konekta.test` users with published passwords.
> After securing your real administrator account, run
> `database/remove_demo_accounts.sql` and change the admin password immediately.

---

## 2. Live / Upgrade-Only Migrations

If you already have an installed database and want to apply only new changes:

| File | What it adds |
|------|-------------|
| `database/update_business_info.sql` | Business info settings, `educational_inquiries` table, Maya payment details |
| `database/migration_add_maya.sql` | Adds `maya` to `payments.payment_method` ENUM (safe on existing data) |

---

## 3. Seeded Role Accounts (from seed.sql)

> [!WARNING]
> **Demo / staging only — never active in production.**
> These accounts and passwords are public in this repository. Run
> `database/remove_demo_accounts.sql` before go-live (see §1).

All passwords are stored as `bcrypt` hashes (`password_hash(..., PASSWORD_DEFAULT)`).

| Role | Name | Email | Password |
|---|---|---|---|
| **Administrator / Owner** | Jessie Dela Cruz | `admin@konekta.test` | `Admin123!` |
| **Staff / Lifeguard Instructor** | Marco Villanueva | `staff@konekta.test` | `Staff123!` |
| **Guest / Client** | Clarisse Mendoza | `client1@konekta.test` | `Client123!` |
| **Guest / Client** | Rafael Soriano | `client2@konekta.test` | `Client456!` |
| **Lifeguard Applicant / Trainee** | Carlo Bautista | `trainee1@konekta.test` | `Trainee123!` |
| **Lifeguard Applicant / Trainee** | Hannah Reyes | `trainee2@konekta.test` | `Trainee456!` |
| **Researcher / Student** | Dr. Elena Pascual | `researcher1@konekta.test` | `Research123!` |
| **Researcher / Student** | Miguel Alcaraz | `researcher2@konekta.test` | `Research456!` |

---

## 4. Schema Architecture (27 Normalized Tables)

1. **Identity & Security (5):** `users`, `trainee_profiles`, `researcher_profiles`, `password_resets`, `login_attempts`
2. **Floating Cottages & Maintenance (5):** `cottages`, `cottage_images`, `amenities`, `cottage_amenities`, `cottage_blackouts`
3. **Water Activities (1):** `water_activities`
4. **Cottage Reservations (3):** `reservations`, `reservation_activities`, `reservation_status_history`
5. **Lifeguard Schooling (5):** `training_programs`, `training_schedules`, `trainee_enrollments`, `enrollment_assessments`, `certificates`
6. **Research Management (2):** `research_reservations`, `research_documents`
7. **Unified Payments (1):** `payments` (polymorphic: exactly one of `reservation_id`, `enrollment_id`, `research_id` is non-null; `payment_method` ENUM includes `gcash`, `maya`, `bank_transfer`, `cash`, `demo`)
8. **Messaging & Notifications (3):** `message_threads`, `messages`, `notifications`
9. **System Configuration & Audit (2):** `system_settings`, `activity_logs`
10. **Educational Inquiries (1):** `educational_inquiries` *(added by update_business_info.sql)*
