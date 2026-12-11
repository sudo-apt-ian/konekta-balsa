# Konekta Balsa — Code Review Critical Fixes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fix all five priority areas from the code review — file uploads, payment system, database setup, security, and tests — without rebuilding or restructuring the application.

**Architecture:** Surgical in-place fixes across 8 existing files. All changes are backward-compatible with the current DB schema and test suite. The plan adds `handleUpload()` as a thin alias to `handleFileUpload()`, adds Maya to the DB enum, hardens `.htaccess`, and fixes `session.php`.

**Tech Stack:** PHP 8+, PDO/MariaDB 10.4, Bootstrap 5, Apache/.htaccess

**Spec:** User's code review request (Priority 1–5 as listed)

## Global Constraints

- Do not rebuild or restructure the application.
- Do not remove any existing module, route, or feature.
- Preserve all existing UI design, file naming, and directory layout.
- Use `handleFileUpload()` as the single canonical upload function; add `handleUpload()` as a backward-compatible alias on top of it.
- Never auto-verify a customer payment; status must remain `pending` until admin verifies.
- Minimum reservation fee (₱2,000) applies ONLY to cottage reservations, not training or research.
- All database changes must be safe to run on an already-seeded database (use `ALTER TABLE ... MODIFY` / `IF NOT EXISTS`).

## Review Focus

- **SVG uploads allowed for payments:** `ALLOWED_IMAGE_TYPES` includes `image/svg+xml` — SVGs can contain JavaScript payloads. The fix strips SVG from both `ALLOWED_IMAGE_TYPES` and the `accept` attribute for payment proofs.
- **`handleUpload()` called but never defined:** `account/pay.php`, `admin/cottages.php`, `researcher/projects.php` all call `handleUpload()` which does not exist → 500 errors on file upload. The fix is to add the alias.
- **MySQL ENUM missing `maya`:** `payments.payment_method` ENUM is `('cash','gcash','bank_transfer','demo')` — `maya` is missing → inserting a Maya payment silently truncates to empty string or rejects the row.
- **`display_errors On` in .htaccess:** Exposes stack traces and DB credentials in production. Must switch to `Off` / log-only.
- **Session `secure => false` hardcoded:** Even on HTTPS, cookies won't be sent with the Secure flag. Must auto-detect HTTPS.

---

## Task 1: Fix `handleUpload()` Undefined Function + File Upload Security

**Files:**
- Modify: `includes/functions.php` (add alias + tighten MIME extension derivation)
- Modify: `config/constants.php` (remove SVG from `ALLOWED_IMAGE_TYPES`)
- Modify: `account/pay.php` (remove SVG from file `accept` attribute)

### Why
`handleUpload()` is called in 3 files but never defined — only `handleFileUpload()` exists. All three callers also rely on the `['ok']` / `['filename']` keys but `handleFileUpload()` returns `['success']` / `['filename']`. Adding `handleUpload()` as a correct alias fixes all three callers with zero changes to those files.

### Steps

- [x] **Step 1: Remove SVG from `ALLOWED_IMAGE_TYPES` in `config/constants.php`**

  Change:
  ```php
  define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);
  define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp', 'svg']);
  ```
  To:
  ```php
  define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
  define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);
  ```

- [x] **Step 2: Add `handleUpload()` alias + MIME-to-extension map in `includes/functions.php`**

  Add after `handleFileUpload()`:
  ```php
  /**
   * Backward-compatible alias for handleFileUpload().
   * Maps server-detected MIME type → safe file extension.
   * Returns ['ok' => bool, 'filename' => string|null, 'error' => string|null]
   */
  function handleUpload(array $file, string $uploadDir, array $allowedExts = ALLOWED_IMAGE_EXT): array
  {
      $mimeToExt = [
          'image/jpeg'       => 'jpg',
          'image/png'        => 'png',
          'image/webp'       => 'webp',
          'image/gif'        => 'gif',
          'application/pdf'  => 'pdf',
          'application/msword' => 'doc',
          'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
      ];
      $allowedMimes = array_keys(array_filter($mimeToExt, fn($ext) => in_array($ext, $allowedExts, true)));
      // Always validate by server-detected MIME, generate extension from MIME map
      $result = handleFileUpload($file, $uploadDir, $allowedMimes ?: ALLOWED_IMAGE_TYPES);
      return [
          'ok'       => (bool)($result['success'] ?? false),
          'filename' => $result['filename'] ?? null,
          'error'    => $result['error'] ?? null,
      ];
  }
  ```

- [x] **Step 3: Fix `handleFileUpload()` to generate extension from server-detected MIME, not user-supplied filename**

  Replace the extension generation lines in `handleFileUpload()`.

- [x] **Step 4: Remove `.svg` from `accept` attribute in `account/pay.php`**

  Change `accept=".jpg,.jpeg,.png,.webp,.svg"` → `accept=".jpg,.jpeg,.png,.webp"`.

- [x] **Step 5: Lint all three modified files**

  Run: `php -l includes/functions.php && php -l config/constants.php && php -l account/pay.php`

---

## Task 2: Payment System — Add Maya to DB ENUM + Min Fee Server Enforcement

**Files:**
- Modify: `database/konekta_balsa_db.sql` (add `maya` to ENUM definition)
- Create: `database/migration_add_maya.sql` (safe ALTER for existing installs)
- Modify: `account/pay.php` (server-side ₱2,000 minimum enforcement for cottage reservations only)
- Modify: `api/payments.php` (align allowed methods list)

### Steps

- [x] **Step 1: Add `maya` to ENUM in `database/konekta_balsa_db.sql`**

  Change: `ENUM('cash','gcash','bank_transfer','demo')`
  To: `ENUM('cash','gcash','maya','bank_transfer','demo')`

- [x] **Step 2: Create `database/migration_add_maya.sql`** (safe for existing live DBs)

  ```sql
  -- Safe migration: add 'maya' to payments.payment_method ENUM
  ALTER TABLE `payments`
    MODIFY COLUMN `payment_method`
      ENUM('cash','gcash','maya','bank_transfer','demo')
      NOT NULL DEFAULT 'cash';
  ```

- [x] **Step 3: Add server-side minimum fee validation in `account/pay.php`**

  After `$amount` is read from POST, add for cottage reservations only:
  ```php
  if ($type === 'reservation' && $paymentMethod !== 'cash' && $isDemo === 0) {
      $effectiveMin = min($minResFee, $balanceDue);
      if ($amount < $effectiveMin - 0.01) {
          setFlash('danger', 'Minimum reservation fee is ' . formatPrice($effectiveMin) . '.');
          redirect(BASE_URL . "/account/pay.php?type={$type}&id={$targetId}");
      }
  }
  ```

- [x] **Step 4: Align `api/payments.php` allowed methods**

  Add `'maya'` to the allowed payment methods list in the API endpoint.

- [x] **Step 5: Lint changed files**

---

## Task 3: Database Setup — Fix README Import Order + SQL ENUM

**Files:**
- Modify: `database/README.md`
- Verify: `database/konekta_balsa_db.sql` (add DROP DATABASE warning comment)

### Steps

- [x] **Step 1: Rewrite `database/README.md` with correct import order**

  Correct order: `konekta_balsa_db.sql` → `update_business_info.sql` → `seed.sql`
  Add prominent warning that `konekta_balsa_db.sql` drops and recreates the database.

---

## Task 4: Security — Harden `.htaccess` + Session Cookies

**Files:**
- Modify: `.htaccess`
- Modify: `config/session.php`

### Steps

- [x] **Step 1: Disable `display_errors` in `.htaccess`**

  Change:
  ```apache
  php_flag display_errors On
  php_value error_reporting 32767
  ```
  To:
  ```apache
  php_flag display_errors Off
  php_flag log_errors On
  php_value error_reporting 32767
  ```

- [x] **Step 2: Auto-detect HTTPS for secure session cookie in `config/session.php`**

  Change hardcoded `'secure' => false` to:
  ```php
  'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
  ```

---

## Task 5: Testing — Run Full Suite + Report

**Files:**
- Run: `tests/run_all_tests.php`

### Steps

- [x] **Step 1: Run all tests (bypass sandbox for DB access)**
- [x] **Step 2: Report actual results**

---

