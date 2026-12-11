# Phase 2: Database Design, Setup & Core Services Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver the complete normalized 27-table `konekta_balsa_db` v2 schema, realistic seed data (`database/seed.sql`), core domain service helpers (overlap & blackout validation, capacity-safe enrollment counting, verified-only balance derivation, threaded messaging), existing-page query compatibility, and automated CLI database tests (`tests/phase2_db_test.php`).

**Architecture:** Evolve the existing 17-table InnoDB schema into 27 normalized tables with foreign keys, CHECK constraints, and composite indexes. Keep compatibility columns where existing pages read them while moving truth to normalized/transactional queries in `includes/functions.php` and `includes/services/`.

**Tech Stack:** MySQL / MariaDB 10.4 (InnoDB, `utf8mb4_unicode_ci`), PHP 8.2 PDO (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES = false`).

**Spec:** `C:\Users\Ian\.gemini\antigravity\brain\ad00b548-1492-44c1-99cc-a970a73b224a\phase1_report.md` (§2 Database Schema v2)

## Global Constraints

- Database name: `konekta_balsa_db` (and `konekta_balsa_test` for automated CLI tests).
- All tables use `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.
- All passwords use `password_hash(..., PASSWORD_DEFAULT)` / `password_verify()`.
- Prevent overlapping cottage reservations (`check_in < :check_out AND check_out > :check_in`) and respect `cottage_blackouts` (`start_date < :check_out AND end_date > :check_in`).
- Prevent enrollment beyond class capacity (`COUNT(active/approved/pending enrollments) < COALESCE(ts.capacity, tp.max_capacity)` under `FOR UPDATE` row lock).
- Paid and balance calculations derive strictly from `payments WHERE status = 'verified'`.
- Existing pages must continue to render without SQL errors after the schema upgrade.

## Review Focus

1. **Adjacent bookings (`check_out == next check_in`):** A guest checking out on `2026-12-10` must NOT block another guest checking in on `2026-12-10`.
2. **Cottage blackout overlap:** A maintenance blackout from `2026-12-15` to `2026-12-18` must block any reservation overlapping those dates.
3. **Unverified or demo payments in balance/revenue:** A `pending` or `rejected` payment must not reduce `balance`, and `is_demo = 1` payments must be separable from real verified revenue.
4. **Polymorphic payment target integrity:** A row in `payments` with zero targets or two targets (`reservation_id` AND `enrollment_id`) must be rejected by the database `CHECK` constraint.
5. **Expired pending holds:** A `pending` reservation whose `hold_expires_at < NOW()` must be expired lazily before checking cottage availability so abandoned bookings do not lock cottages forever.

---

### Task 1: Upgrade `database/konekta_balsa_db.sql` to v2 (27 Tables) & Create `database/seed.sql`

**Files:**
- Modify: `database/konekta_balsa_db.sql`
- Create: `database/seed.sql`
- Create: `database/README.md`

**Interfaces:**
- Produces 27 tables in `konekta_balsa_db`:
  1. `users` (adds `failed_login_count`, `locked_until`)
  2. `trainee_profiles` (`user_id` PK/FK, `birthdate`, `sex`, `swimming_level`, `emergency_contact_name`, `emergency_contact_phone`, `medical_notes`, `medical_clearance_path`)
  3. `researcher_profiles` (`user_id` PK/FK, `institution`, `department`, `program`, `student_or_faculty_id`, `adviser_name`, `adviser_email`)
  4. `password_resets` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`)
  5. `login_attempts` (`id`, `email`, `ip_address`, `succeeded`, `attempted_at`)
  6. `cottages` (adds `location_Spot`, `day_use_price`)
  7. `cottage_images`
  8. `amenities`
  9. `cottage_amenities`
  10. `cottage_blackouts` (`id`, `cottage_id`, `start_date`, `end_date`, `reason`, `created_by`, `created_at`)
  11. `water_activities` (adds `slug`, `min_age`, `requires_lifeguard`, `equipment_included`)
  12. `reservations` (adds `booking_type` ENUM `'overnight'`,`'day_use'`, `cottage_subtotal`, `activities_subtotal`, `down_payment_required`, `amount_paid`, `payment_status` ENUM `'unpaid'`,`'partial'`,`'paid'`,`'refunded'`, `hold_expires_at`, `confirmed_by`, `confirmed_at`, `checked_in_at`, `checked_out_at`; keeps `down_payment` & `balance` synced for backward compatibility)
  13. `reservation_activities`
  14. `reservation_status_history` (`id`, `reservation_id`, `from_status`, `to_status`, `changed_by`, `notes`, `created_at`)
  15. `training_programs` (`max_capacity` kept + `slug` added)
  16. `training_schedules` (adds `batch_code`, `capacity` INT UNSIGNED; keeps `enrolled_count` synced for legacy queries while service queries compute live counts)
  17. `trainee_enrollments` (adds `approved_by`, `approved_at`, `rejection_reason`, `final_grade`)
  18. `enrollment_assessments` (`id`, `enrollment_id`, `skill_area`, `score`, `max_score`, `passed`, `remarks`, `assessed_by`, `assessed_at`)
  19. `certificates` (`id`, `enrollment_id` UNIQUE, `certificate_number` UNIQUE, `issued_by`, `issued_at`, `valid_until`, `remarks`)
  20. `research_reservations` (adds `reference_code` UNIQUE, `cottage_id` NULL, `adviser_name`, `adviser_email`, `fee`, `payment_status`, `reviewed_by`, `reviewed_at`; keeps `approved_by`, `approved_at`)
  21. `research_documents` (`id`, `research_id`, `doc_type`, `title`, `file_path`, `uploaded_by`, `created_at`)
  22. `payments` (`reservation_id` NULL, `enrollment_id` NULL, `research_id` NULL with CHECK `(reservation_id IS NOT NULL) + (enrollment_id IS NOT NULL) + (research_id IS NOT NULL) = 1`, `is_demo` TINYINT(1), `rejection_reason`)
  23. `message_threads` (`id`, `subject`, `category`, `client_user_id`, `assigned_to`, `reservation_id` NULL, `enrollment_id` NULL, `research_id` NULL, `status`, `client_last_read_at`, `staff_last_read_at`, `last_message_at`, `created_at`, `updated_at`)
  24. `messages` (`id`, `thread_id` NULL, `sender_id`, `receiver_id` NULL, `subject` NULL, `body`, `parent_id` NULL, `is_read`, `read_at`, `created_at`)
  25. `notifications` (adds `read_at`)
  26. `system_settings`
  27. `activity_logs`

- [ ] **Step 1: Write `database/konekta_balsa_db.sql` with all 27 tables and default settings/accounts/catalog**
- [ ] **Step 2: Write `database/seed.sql` with rich sample data across all 5 roles (cottages, amenities, activities, training programs, schedules, enrollments, assessments, certificates, research requests, reservations, payments, threads, notifications)**
- [ ] **Step 3: Write `database/README.md` documenting import instructions and demo credentials**

---

### Task 2: Implement Core Domain Services & Update `includes/functions.php` and `includes/auth.php`

**Files:**
- Modify: `includes/functions.php`
- Modify: `includes/auth.php`
- Modify: `public/login.php`
- Modify: `public/register.php`
- Delete: `setup_demo_accounts.php`

**Interfaces:**
- `expireStaleReservationHolds(?PDO $db = null): int`
- `isCottageAvailable(int $cottageId, string $checkIn, string $checkOut, ?int $excludeReservationId = null): bool` (checks both active `reservations` and `cottage_blackouts` after expiring stale holds)
- `calculateCottageTotal(array $cottage, string $checkIn, string $checkOut, string $bookingType = 'overnight'): float`
- `getScheduleEnrolledCount(int $scheduleId): int` (live count from `trainee_enrollments WHERE status IN ('pending','approved','active')`)
- `hasTrainingSlots(int $scheduleId): bool` (compares live count against `COALESCE(ts.capacity, tp.max_capacity)`)
- `syncReservationPaymentTotals(int $reservationId, ?PDO $db = null): array` (recomputes `amount_paid`, `balance`, `down_payment`, `payment_status` strictly from `payments WHERE status = 'verified'`)
- `getRealVerifiedRevenue(?PDO $db = null): float` (`SUM(amount)` where `status = 'verified' AND is_demo = 0`, minus refunded)

- [ ] **Step 1: Remove `ensureDemoAccounts()` calls from `public/login.php` and `public/register.php`, and remove `setup_demo_accounts.php`**
- [ ] **Step 2: Update `includes/functions.php` with blackout-aware `isCottageAvailable()`, stale hold expiration, live training capacity calculation, and verified-payment balance synchronization**
- [ ] **Step 3: Update `admin/dashboard.php` to use prepared statements and exclude `is_demo = 1` from real revenue (or show demo revenue separately)**

---

### Task 3: Automated CLI Database & Integrity Test Suite

**Files:**
- Create: `tests/phase2_db_test.php`

**Interfaces:**
- Runs via `d:\xampp\php\php.exe tests/phase2_db_test.php` against `konekta_balsa_db` (and verifies schema + seed + 8 integrity rules).

- [ ] **Step 1: Write `tests/phase2_db_test.php` testing:**
  1. All 27 tables exist in `konekta_balsa_db`.
  2. All 5 role demo accounts exist and verify with `password_verify()`.
  3. Overlapping cottage reservation is rejected by `isCottageAvailable()`, while adjacent `check_out == check_in` is allowed.
  4. Cottage blackout blocks `isCottageAvailable()` for overlapping dates.
  5. Stale pending reservation hold (`hold_expires_at < NOW()`) is expired by `expireStaleReservationHolds()` and frees the cottage.
  6. Training capacity check `hasTrainingSlots()` blocks when live enrollments reach capacity.
  7. `syncReservationPaymentTotals()` ignores `pending`/`rejected` payments and updates `balance` only on `verified` payments.
  8. Polymorphic `payments` CHECK constraint rejects rows with 0 or 2 targets.
- [ ] **Step 2: Start MySQL (or temporary MariaDB instance on port 3306 if service isn't started), import `database/konekta_balsa_db.sql` and `database/seed.sql`, and run `tests/phase2_db_test.php`**
