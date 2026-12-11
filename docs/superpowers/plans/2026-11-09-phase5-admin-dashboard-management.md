# Phase 5: Admin Dashboard & Core Management Modules Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the shared Lagoon Editorial Admin Shell (`includes/admin_header.php`, `includes/admin_footer.php`) and complete, database-backed CRUD modules for Admin Dashboard (`admin/dashboard.php`), User Management (`admin/users.php`), Floating Cottage & Blackout Management (`admin/cottages.php`), Water Activity Management (`admin/activities.php`), System Settings (`admin/settings.php`), and Activity Audit Log (`admin/activity_log.php`).

**Architecture:** All admin modules require `requireRole(ROLE_ADMIN)`, validate CSRF tokens on every `POST`, use PDO prepared statements and transactions, log every mutation via `logActivity()`, and share `includes/admin_header.php` + `includes/admin_footer.php`.

**Tech Stack:** PHP 8.2 PDO, MySQL (InnoDB), Bootstrap 5.3.3, Lagoon Editorial CSS.

**Spec:** `C:\Users\Ian\.gemini\antigravity\brain\ad00b548-1492-44c1-99cc-a970a73b224a\phase1_report.md` (§4 & §6 Phase 5)

---

### Task 1: Shared Admin Layout Shell (`includes/admin_header.php` & `includes/admin_footer.php`) & Upgraded `admin/dashboard.php`

**Files:**
- Create: `includes/admin_header.php`
- Create: `includes/admin_footer.php`
- Modify: `admin/dashboard.php`

- [ ] **Step 1: Create `includes/admin_header.php` and `includes/admin_footer.php` with live sidebar counters and Lagoon Editorial styling**
- [ ] **Step 2: Upgrade `admin/dashboard.php` to use the shared Admin Shell and show live operational queues**

---

### Task 2: User Management CRUD (`admin/users.php`)

**Files:**
- Modify: `admin/users.php`

- [ ] **Step 1: Implement user search/role filter, create user (all 5 roles), edit user & role, reset password, unlock lockout, and toggle active status (preventing self-deactivation)**

---

### Task 3: Floating Cottage, Amenities & Maintenance Blackout CRUD (`admin/cottages.php`)

**Files:**
- Modify: `admin/cottages.php`

- [ ] **Step 1: Implement create/edit cottage with weekday/weekend/day-use/holiday rates, amenity checkbox syncing (`cottage_amenities`), status toggle, and maintenance blackout creation/deletion (`cottage_blackouts`)**

---

### Task 4: Water Activity CRUD (`admin/activities.php`), System Settings (`admin/settings.php`), and Audit Log (`admin/activity_log.php`)

**Files:**
- Create: `admin/activities.php`
- Modify: `admin/settings.php`
- Modify: `admin/activity_log.php`

- [ ] **Step 1: Create `admin/activities.php` with full CRUD & search for `water_activities`**
- [ ] **Step 2: Upgrade `admin/settings.php` into a working grouped settings editor and `admin/activity_log.php` with search, table filter, and pagination**

---

### Task 5: Automated Phase 5 Test Suite (`tests/phase5_admin_test.php`)

**Files:**
- Create: `tests/phase5_admin_test.php`

- [ ] **Step 1: Run `tests/phase5_admin_test.php` to verify all admin pages and CRUD logic**

