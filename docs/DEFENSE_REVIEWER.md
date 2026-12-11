# Konekta Balsa — Capstone / Thesis Defense Reviewer

> **System:** Konekta Balsa (*Kuya Jessie's Floating Houses — Calatagan, Batangas*)
> **Stack:** Native PHP 8+ (PDO), MySQL (`utf8mb4`), Bootstrap 5, Vanilla JS (AJAX/Fetch), QRCode.js, Chart.js, Google OAuth 2.0, Brevo API / Gmail SMTP
> **User Roles (5):** `admin` (Administrator), `staff` (Staff / Instructor), `guest` (Guest / Client), `trainee` (Lifeguard Trainee), `researcher` (Researcher / Student)

---

## 1. System Architecture Overview

```mermaid
flowchart TD
    U["User Browser (5 Roles + Public)"] --> P["Portal Pages (public/, guest/, trainee/, researcher/, staff/, admin/, account/)"]
    U --> A["AJAX / REST APIs (api/*.php)"]
    P --> S["Service Layer (includes/services/*.php)"]
    A --> S
    P --> F["Core Helpers & Auth (includes/auth.php, functions.php, mailer.php)"]
    A --> F
    S --> F
    F --> C["Config & Security (config/database.php, session.php, constants.php)"]
    C --> DB[("MySQL Database — konekta_balsa_db (27 Tables)")]
```

---

## 2. Live Defense Quick-Find Cheat Sheet ("Show Me in Code")

Use this table during your live Q&A to jump directly to the exact file and line when a panelist asks to see how a feature works:

| If the Panelist Asks... | Open This File & Line | Key Function / Mechanism |
| :--- | :--- | :--- |
| **How do you connect to MySQL & prevent SQL Injection?** | `config/database.php` (L33–L67) | `getDBConnection()` — Singleton PDO with `ATTR_EMULATE_PREPARES => false` and parameterized `?` queries |
| **How do you hash passwords?** | `public/register.php` (L102), `includes/auth.php` (L234) | `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) & `password_verify()` |
| **How do you prevent brute-force login attacks?** | `includes/auth.php` (L106–L250) | `isLoginThrottled()` & `recordLoginAttempt()` — Max **5 attempts** → **15-minute lockout** (per email & IP) |
| **How do you enforce Role-Based Access Control (RBAC)?** | `config/session.php` (L112–L240) | `isLoggedIn()` (live DB re-check!), `hasRole()`, `requireLogin()`, `requireRole()` |
| **How do you prevent CSRF attacks?** | `config/session.php` (L247–L309) | `generateCSRFToken()`, `validateCSRFToken()` (`hash_equals`), `requireCsrf()`, `csrfField()` |
| **How do you prevent XSS attacks?** | `includes/functions.php` (L22–L25) | `e()` wrapper using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` |
| **How do you prevent double-booking a cottage?** | `guest/cottages.php` (L120–L152) & `includes/functions.php` (L259–L344) | `SELECT ... FOR UPDATE` row lock + `isCottageAvailable()` (checks overlaps + blackouts) + `expireStaleReservationHolds()` |
| **How is dynamic cottage pricing computed?** | `includes/functions.php` (L362–L531) | `getCottageRateTiers()`, `calculateCottageTotal()`, `calculateReservationFee()` (₱2,000 min deductible) |
| **How do you prevent invalid booking status jumps?** | `includes/services/reservation_service.php` (L28–L155) | `transitionReservationStatus()` — Role-based state machine + `FOR UPDATE` + status history log |
| **How do you prevent payment overpayment or over-refund?** | `includes/services/payment_service.php` (L234–L383) | `paymentWouldOverpay()` & `processPaymentRefund()` (cumulative cap + DB transaction) |
| **How do you secure uploaded proofs & research PDFs?** | `includes/functions.php` (L805–L857) & `api/file.php` (L18–L103) | `handleFileUpload()` (`finfo` MIME check + blocks PHP/HTML/SVG) + `api/file.php` (owner/staff check + `realpath` anti-path-traversal) |
| **How does QR receipt & certificate verification work?** | `public/verify.php` (L28–L293) & `includes/services/training_service.php` (L21–L48) | `verifyLifeguardCertificate()`, `maskGuestDisplayName()` (privacy masking), `QRCode` in `account/receipt.php` & `trainee/certificate.php` |
| **How does Password Reset OTP work securely?** | `includes/auth.php` (L445–L660) | `createPasswordResetCode()` (6-digit `random_int`, 60s cooldown, SHA-256 domain-separated hash) & `consumePasswordResetCode()` (max 5 guesses, 15 min expiry) |
| **How does Google Sign-In (OAuth 2.0) work?** | `api/auth/google.php` & `api/auth/google_callback.php` (L29–L140) | CSRF `state` validation (`hash_equals`), token exchange via cURL, OpenID Connect `userinfo` verification |
| **How do you send real emails?** | `includes/mailer.php` (L104–L204) | `dispatchAppEmail()` — Automatic fallback between Brevo HTTPS API v3 and custom zero-dependency Gmail SMTP (`STARTTLS`/`SSL`) |
| **Where is the Audit Trail / Activity Log?** | `includes/functions.php` (L751–L792) | `logActivity()` — Records actor, action, table, record ID, JSON old/new values, and IP address |

---

## 3. Detailed Function & Module Reference

### A. Database & Configuration

| Function / Block | File & Lines | What It Does |
| :--- | :--- | :--- |
| `getDBConnection()` | `config/database.php` (L33–L67) | Singleton PDO connection. Sets `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false` (true prepared statements), `utf8mb4`, and syncs MySQL timezone to `+08:00` (Asia/Manila). |
| `db()` | `config/database.php` (L75–L78) | Global shorthand helper returning `getDBConnection()`. |
| `BASE_URL`, Roles, Statuses | `config/constants.php` (L17–L200) | Auto-detects `BASE_URL` for XAMPP/Hostinger/Vercel, defines all 5 role constants (`ROLE_ADMIN`, `ROLE_STAFF`, `ROLE_GUEST`, `ROLE_TRAINEE`, `ROLE_RESEARCHER`), dashboard routes, and status badge maps. |
| `getGoogleOAuthConfig()` / `isGoogleOAuthConfigured()` | `config/google_oauth.php` (L21–L50) | Loads Google OAuth Client ID, Secret, and Redirect URI from env/config and checks if Google Sign-In is enabled. |

---

### B. Session Security, RBAC & CSRF Protection (`config/session.php`)

| Function / Block | Lines | What It Does |
| :--- | :--- | :--- |
| **Session Hardening & Timeouts** | L12–L76 | Sets custom cookie name `WAVERESERVE_SID`, `use_strict_mode=1`, `httponly=true`, `samesite=Lax`, auto `secure` on HTTPS. Enforces **2-hour idle timeout**, **12-hour absolute timeout**, and regenerates session ID every **30 minutes** against session fixation. |
| `setFlash()` / `getFlash()` | L84–L105 | One-time flash alerts stored in `$_SESSION['_kb_flash']` that survive a single redirect. |
| `isLoggedIn()` | L112–L153 | Checks session AND **re-validates against MySQL `users` table once per request** (`is_active = 1` and current `role`). If an admin deactivates a user or changes their role, it takes effect immediately (fail-closed). |
| `currentUserId()` / `currentUserRole()` / `currentUserName()` | L160–L186 | Session accessors for the authenticated user's ID, role, and full name. |
| `hasRole()` | L194–L203 | Strict type-checked (`in_array(..., true)`) check for a single role or array of allowed roles. |
| `requireLogin()` | L208–L219 | Redirects unauthenticated users to `public/login.php` with a warning flash. |
| `requireRole()` | L226–L240 | Enforces RBAC on portal/admin pages. Unauthorized users are redirected to their own role's dashboard. |
| `generateCSRFToken()` | L247–L253 | Generates a 256-bit cryptographically secure token via `bin2hex(random_bytes(32))`. |
| `validateCSRFToken()` | L261–L265 | Constant-time comparison using `hash_equals()` to prevent timing attacks. |
| `requireCsrf()` | L273–L298 | Validates `POST['csrf_token']` or `X-CSRF-Token` header. Returns HTTP `419` JSON for AJAX requests or redirects (`303`) for standard forms. |
| `csrfField()` | L305–L309 | Outputs `<input type="hidden" name="csrf_token" ...>` for HTML forms. |

---

### C. Authentication, Brute-Force Protection, Google OAuth & Password Reset

| Function | File & Lines | What It Does |
| :--- | :--- | :--- |
| `currentUser()` | `includes/auth.php` (L34–L97) | Fetches and caches the full active `users` row per request. Destroys session if user was deleted/deactivated. |
| `isLoginThrottled()` | `includes/auth.php` (L106–L156) | Checks (1) `users.locked_until > NOW()` and (2) `COUNT(*)` of failed rows in `login_attempts` for the same email OR IP in the last 15 minutes (threshold: 5). |
| `recordLoginAttempt()` | `includes/auth.php` (L165–L207) | Logs every attempt to `login_attempts`. On success: resets `failed_login_count` & `locked_until`. On failure: increments counter and locks account for 15 mins on the 5th failure. |
| `authenticateUser()` | `includes/auth.php` (L217–L250) | Main sign-in pipeline: checks throttle → fetches user → `password_verify()` → checks `is_active = 1` → records attempt. |
| `loginUser()` | `includes/auth.php` (L257–L279) | Calls `session_regenerate_id(true)`, populates session variables, clears old CSRF token so a fresh one is minted, updates `last_login_at`. |
| `logoutUser()` | `includes/auth.php` (L284–L302) | Clears `$_SESSION`, expires the session cookie, and calls `session_destroy()`. |
| `createPasswordResetToken()` / `verifyPasswordResetToken()` / `consumePasswordResetToken()` | `includes/auth.php` (L328–L439) | 64-char hex link reset flow (stores only SHA-256 hash, 60-min expiry, atomic single-use transaction). |
| `hashPasswordResetCode()` | `includes/auth.php` (L445–L448) | Domain-separated SHA-256 hash (`'otp:' . $userId . ':' . $code`) so 6-digit OTPs never collide across users. |
| `createPasswordResetCode()` | `includes/auth.php` (L458–L525) | Generates a 6-digit OTP via `random_int(0, 999999)`, enforces 60-second resend cooldown, invalidates old codes, expires in 15 minutes. |
| `consumePasswordResetCode()` | `includes/auth.php` (L537–L660) | Verifies email + 6-digit OTP, enforces max 5 failed guesses (invalidates OTP on 5th wrong guess), updates password inside a DB transaction, and clears login lockouts. |
| `ensureRoleExtendedProfile()` / `getExtendedProfile()` | `includes/auth.php` (L669–L720) | Creates/fetches role-specific profile rows in `trainee_profiles` or `researcher_profiles`. |
| `changeUserPassword()` | `includes/auth.php` (L731–L757) | Verifies current password before hashing & updating the new password (min 8 chars). |
| **Google OAuth 2.0 Flow** | `api/auth/google.php` & `api/auth/google_callback.php` (L29–L140) | Generates anti-CSRF `state` token, exchanges auth `code` for access token at `oauth2.googleapis.com/token`, verifies email via `openidconnect.googleapis.com/v1/userinfo`, logs in existing user or routes new user to `public/google_complete.php`. |
| **Registration / Login / Reset Pages** | `public/register.php` (L102–L120), `public/login.php` (L41–L44), `public/forgot_password.php` (L45–L60), `public/reset_password.php` (L56–L115) | Entry points calling the auth functions above with CSRF enforcement. |

---

### D. Floating Cottage Reservations, Anti-Double-Booking & Pricing

| Function / Endpoint | File & Lines | What It Does |
| :--- | :--- | :--- |
| `generateReferenceCode()` | `includes/functions.php` (L193–L208) | Generates unique booking code `KB-YYMMDD-XXXX` with DB collision check. |
| `expireStaleReservationHolds()` | `includes/functions.php` (L259–L278) | Lazy expiration: automatically cancels `pending` reservations whose `hold_expires_at < NOW()` and have no pending/verified payments, freeing dates for other guests. |
| `isCottageAvailable()` | `includes/functions.php` (L292–L344) | Runs `expireStaleReservationHolds()`, normalizes `day_use` vs `overnight` `[start, end)` intervals, then checks both active `reservations` and `cottage_blackouts` for overlaps. |
| `getCottageRateTiers()` | `includes/functions.php` (L362–L399) | Returns Kuya Jessie's official 3-tier guest pricing (10 pax below, 12–15 pax, 16–20 pax) for both Daytour (₱8,500 / ₱10,000 / ₱12,500) and Overnight (₱12,000 / ₱15,000 / ₱20,000). |
| `calculateCottageTotal()` / `calculateReservationTotal()` | `includes/functions.php` (L480–L553) | Computes exact subtotal from cottage tier, booking type (`day_use` vs `overnight`), guest count, and number of nights/days. |
| `calculateReservationFee()` | `includes/functions.php` (L521–L531) | Computes required deductible reservation fee (`min($totalAmount, getSetting('min_reservation_fee', 2000))`). |
| **Atomic Booking Creation** | `guest/cottages.php` (L120–L245) | Locks cottage row (`SELECT * FROM cottages WHERE id = ? FOR UPDATE`) inside a DB transaction, re-checks `isCottageAvailable()`, inserts into `reservations` + `reservation_activities`, and sends `sendBookingReceivedEmail()`. |
| `transitionReservationStatus()` | `includes/services/reservation_service.php` (L28–L155) | Role-based state machine (`pending → confirmed → checked_in → completed`, plus `cancelled` / `no_show`). Uses `FOR UPDATE`, re-verifies availability on confirm, logs to `reservation_status_history`, notifies guest, and writes audit log. |
| `getReservationDetails()` | `includes/services/reservation_service.php` (L164–L203) | Fetches full reservation joined with guest, cottage, water activity add-ons, and status history timeline. |
| **Live Availability & Quote API** | `api/availability.php` (L22–L120) | AJAX endpoint returning real-time availability, capacity validation, cottage subtotal, and water activity add-on quote. |
| **Reservation AJAX API** | `api/reservations.php` | GET reservation details; POST CSRF-protected status transitions via `transitionReservationStatus()`. |

---

### E. Payment Ledger, Verification, On-Site Cash & Refunds

| Function / Endpoint | File & Lines | What It Does |
| :--- | :--- | :--- |
| `syncReservationPaymentTotals()` | `includes/functions.php` (L563–L612) | Recomputes `amount_paid`, `balance`, and `payment_status` (`unpaid`/`partial`/`paid`/`refunded`) strictly from `verified` payments minus `refund` rows. |
| `syncTargetPaymentLedger()` | `includes/services/payment_service.php` (L27–L98) | Polymorphic ledger sync across all 3 billable modules: `reservations`, `trainee_enrollments`, and `research_reservations`. |
| `recordOnsiteCashPayment()` | `includes/services/payment_service.php` (L112–L225) | Used by Admin & Staff at the pier desk. Inserts an immediately `verified` cash payment (`CASH-YYMMDD-XXXX`), syncs ledger, notifies client with receipt link, and logs audit trail inside a transaction. |
| `paymentWouldOverpay()` | `includes/services/payment_service.php` (L234–L272) | Guardrail that checks if verifying a pending payment would push net verified payments above the amount owed (with ₱0.01 float tolerance). |
| `processPaymentRefund()` | `includes/services/payment_service.php` (L283–L383) | Admin-only partial/full refund. Enforces cumulative refund cap (cannot exceed original payment), inserts `RFD-YYMMDD-XXXX` refund row, updates ledger, notifies client, and logs activity. |
| `getRealVerifiedRevenue()` | `includes/functions.php` (L620–L630) | Calculates net verified real revenue (`is_demo = 0`, verified inflows minus refunds), separating real money from demo transactions. |
| **Client Payment Submission** | `account/pay.php` (L188–L240) | Handles GCash / Maya / BDO Bank Transfer proof upload via `handleUpload()` into `uploads/payments` and inserts `pending` payment record. |
| **Admin Payment Verification** | `admin/payments.php` (L86–L195) | Verifies (with `paymentWouldOverpay()` check + `sendPaymentVerifiedEmail()`), rejects with reason, or triggers `processPaymentRefund()`. |
| **Official Printable QR Receipt** | `account/receipt.php` (L88–L230) | Generates printable official receipt with a QR code pointing to `/public/verify.php?code=...`. |

---

### F. Lifeguard Schooling, Assessments & Certificate Verification

| Function / Endpoint | File & Lines | What It Does |
| :--- | :--- | :--- |
| `generateEnrollmentCode()` | `includes/functions.php` (L216–L229) | Generates unique enrollment reference `TRN-YYMM-XXXX`. |
| `getScheduleEnrolledCount()` / `syncScheduleEnrolledCount()` / `hasTrainingSlots()` | `includes/functions.php` (L641–L690) | Computes live active enrollment count for a batch, syncs `training_schedules.enrolled_count`, and checks remaining capacity against `COALESCE(ts.capacity, tp.max_capacity)`. |
| `recordTraineeAssessment()` | `includes/services/training_service.php` (L61–L134) | Inserts a skill score (0–100, pass >= 75%) into `enrollment_assessments`, automatically recomputes `AVG(score)` into `trainee_enrollments.final_grade`, notifies trainee, and logs activity. |
| `verifyLifeguardCertificate()` | `includes/services/training_service.php` (L21–L48) | Looks up an official certificate (`KB-CERT-YYYY-NNNN`) joined with trainee, batch, program, grade, and issuer details. |
| **Certificate Issuance & Printable QR Cert** | `admin/enrollments.php` (L111–L120) & `trainee/certificate.php` (L28–L133) | Issues rows into `certificates` upon completion and renders the printable lifeguard certificate with an embedded QR code. |
| **Public QR Verification Registry** | `public/verify.php` (L28–L293) & `api/training.php` | Publicly verifies Booking Codes (`KB-...`), Payment Receipts, and Lifeguard Certificates (`KB-CERT-...`). Uses `maskGuestDisplayName()` (L28) to protect personal privacy (e.g., `J*** D***`) while proving authenticity. |

---

### G. Marine Research Portal & Secure Private File Serving

| Function / Endpoint | File & Lines | What It Does |
| :--- | :--- | :--- |
| `generateResearchCode()` | `includes/functions.php` (L237–L250) | Generates unique research project code `RES-YYMM-XXXX`. |
| **Research Proposal Submission** | `researcher/new-project.php` (L120–L170) | Uploads PDF/DOC/DOCX proposal into `uploads/research`, inserts into `research_reservations` and `research_documents`. |
| `handleFileUpload()` / `handleUpload()` | `includes/functions.php` (L805–L905) | Server-side MIME inspection via `finfo(FILEINFO_MIME_TYPE)`, size cap enforcement, explicit blocklist for PHP/HTML/SVG, and randomized filename (`uniqid('kb_', true)`) with extension derived strictly from detected MIME type. |
| **Authenticated Private File Viewer** | `api/file.php` (L18–L103) | Serves `payment_proof` and `research_doc` files ONLY to the record owner, Staff, or Admin. Prevents path traversal using `realpath()` prefix validation, sends `X-Content-Type-Options: nosniff` and `Content-Security-Policy: default-src 'none'; sandbox`. |

---

### H. Threaded Messaging, Notifications & Audit Trail

| Function / Endpoint | File & Lines | What It Does |
| :--- | :--- | :--- |
| `createMessageThread()` | `includes/services/message_service.php` (L29–L107) | Opens a client-to-resort thread (`message_threads` + first `messages` row), auto-routes `training` inquiries to Staff and others to Admin, sends notification, and logs activity. |
| `postThreadReply()` | `includes/services/message_service.php` (L120–L220) | Enforces thread ownership (clients can only reply to their own threads; Admin/Staff can reply to any), updates thread status & read timestamps, and notifies the other party. |
| `createNotification()` / `getUnreadNotificationCount()` / `getUnreadMessageCount()` | `includes/functions.php` (L703–L741) | Inserts in-app notifications and fetches unread badge counters. |
| `notifyRoleUsers()` / `markUserNotificationsRead()` | `includes/services/notification_service.php` (L24–L73) | Broadcasts alerts to all active users of a role (e.g., all Admins) and marks single or all notifications as read. |
| `logActivity()` | `includes/functions.php` (L751–L792) | Centralized audit trail inserting into `activity_logs` with JSON `old_values`, `new_values`, and client `ip_address`. |
| **Messaging & Notification APIs** | `api/messages.php` & `api/notifications.php` | AJAX endpoints for live badge polling, marking read, and sending thread replies. |

---

### I. Transactional Email System (`includes/mailer.php`)

| Function | Lines | What It Does |
| :--- | :--- | :--- |
| `getMailConfig()` / `isBrevoConfigured()` / `isSmtpConfigured()` | L19–L98 | Loads mail credentials from environment variables or `config/mail.php`. |
| `sendBrevoMail()` | L104–L179 | Sends HTML + plain-text emails over HTTPS (port 443) via Brevo API v3 — works even on shared hosts that block SMTP ports. |
| `sendSmtpMail()` | L285–L440 | Zero-dependency PHP socket SMTP client supporting `STARTTLS` (587) and implicit `SSL` (465) with header injection sanitization (`sanitizeMailHeader()`, L209). |
| `dispatchAppEmail()` | L186–L204 | Automatically prefers Brevo HTTPS API and falls back to SMTP. |
| `sendPasswordResetCodeEmail()` | L443–L545 | Sends branded 6-digit OTP password reset email. |
| `sendBookingReceivedEmail()` / `sendReservationStatusEmail()` / `sendPaymentVerifiedEmail()` | L624–L750 | Branded HTML transactional emails for booking creation, status updates, and payment verification receipts. |

---

### J. Reporting, Analytics, Utilities & Frontend JS

| Function / Feature | File & Lines | What It Does |
| :--- | :--- | :--- |
| **Operational & Financial CSV Export** | `admin/reports.php` (L73–L115) | Streams downloadable UTF-8 CSV reports (`fputcsv`) covering cottage occupancy/revenue, lifeguard schooling metrics, and real verified revenue. |
| **Live Analytics JSON API** | `api/reports.php` (L23–L73) | Admin/Staff-only endpoint returning real vs. demo revenue, cottage performance, training completion, and research breakdowns. |
| **Interactive Charts & Table Filters** | `admin/dashboard.php` (L698–L860) | `renderTrendChart()` (Chart.js revenue/booking trends) and `applyResFilters()` (live client-side reservation filtering). |
| **Interactive Availability Calendar** | `public/cottage.php` (L411–L550) | `dayState()`, `isSelectedDate()`, `renderCal()` — Visual monthly availability calendar highlighting booked & blackout dates. |
| **Global Helpers (XSS, Redirects, Settings, Pagination)** | `includes/functions.php` (L22–L1173) | `e()` (L22), `safeRedirectTarget()` (L30, prevents open redirects), `paginate()` / `renderPagination()` (L917–997), `getSetting()` / `setSetting()` (L1009–1049), `jsonSuccess()` / `jsonError()` (L1073–1095). |

---

## 4. Database Schema Map (27 Tables)

Full schema in `database/konekta_balsa_db.sql`:

| Domain | Tables (with Line Numbers) |
| :--- | :--- |
| **Auth & Users (5)** | `users` (L28), `trainee_profiles` (L55), `researcher_profiles` (L76), `password_resets` (L96), `login_attempts` (L116) |
| **Cottages & Activities (6)** | `cottages` (L131), `cottage_images` (L159), `amenities` (L177), `cottage_amenities` (L190), `cottage_blackouts` (L206), `water_activities` (L230) |
| **Reservations (3)** | `reservations` (L255), `reservation_activities` (L311), `reservation_status_history` (L338) |
| **Lifeguard Schooling (5)** | `training_programs` (L360), `training_schedules` (L384), `trainee_enrollments` (L418), `enrollment_assessments` (L457), `certificates` (L481) |
| **Marine Research (2)** | `research_reservations` (L505), `research_documents` (L552) |
| **Payments (1)** | `payments` (L574 — polymorphic links to `reservation_id`, `enrollment_id`, or `research_id`) |
| **Comms & System (5)** | `message_threads` (L628), `messages` (L669), `notifications` (L704), `system_settings` (L727), `activity_logs` (L742) |

---

## 5. Top 10 Likely Defense Questions & Strong Answers

1. **"What happens if two guests try to book the same floating cottage on the exact same date at the exact same second?"**
   - **Answer:** In `guest/cottages.php` (L120–L152), we wrap the booking inside a MySQL transaction and lock the cottage row using `SELECT * FROM cottages WHERE id = ? FOR UPDATE`. The second request waits until the first commits, then `isCottageAvailable()` (`includes/functions.php`, L292–L344) detects the newly inserted overlap and rejects the duplicate booking.
2. **"What if a guest books a cottage but never pays — does it block the date forever?"**
   - **Answer:** No. Pending reservations have a `hold_expires_at` timestamp. Before any availability check or status transition, `expireStaleReservationHolds()` (`includes/functions.php`, L259–L278) automatically cancels expired unpaid holds so the dates become available again.
3. **"How do you protect against SQL Injection, XSS, and CSRF?"**
   - **Answer:**
     - **SQL Injection:** Every query uses PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false` (`config/database.php`, L49).
     - **XSS:** Every dynamic HTML output is escaped via `e()` (`htmlspecialchars` with `ENT_QUOTES` and `UTF-8`, `includes/functions.php`, L22).
     - **CSRF:** Every state-changing POST/AJAX action validates a 256-bit session token using constant-time `hash_equals()` via `requireCsrf()` (`config/session.php`, L273–L298).
4. **"What if an admin deactivates a staff or guest account while they are currently logged in?"**
   - **Answer:** `isLoggedIn()` (`config/session.php`, L112–L153) re-validates the user's `is_active` flag and `role` against MySQL on every request, immediately revoking access without waiting for the session to expire.
5. **"How do you prevent someone from uploading a malicious PHP shell disguised as a payment receipt image?"**
   - **Answer:** `handleFileUpload()` (`includes/functions.php`, L805–L857) inspects the actual binary MIME type with PHP's `finfo`, explicitly rejects `application/x-httpd-php`, `text/html`, and `image/svg+xml`, renames the file with `uniqid()`, and derives the extension from the server-detected MIME type rather than the user's filename.
6. **"Can a guest view another guest's payment receipt or a researcher's confidential proposal by guessing the file URL?"**
   - **Answer:** No. Private files are served through `api/file.php` (L18–L103), which checks that the logged-in user is either the record owner, Staff, or Admin, and uses `realpath()` prefix checks to block `../` path traversal.
7. **"How do you ensure payment totals, balances, and refunds stay accurate?"**
   - **Answer:** We never trust client-submitted balances. `syncTargetPaymentLedger()` (`includes/services/payment_service.php`, L27–L98) and `syncReservationPaymentTotals()` (`includes/functions.php`, L563–L612) always recompute `amount_paid` and `balance` from verified rows in `payments`. `paymentWouldOverpay()` (L234) blocks overpayments, and `processPaymentRefund()` (L283) enforces a cumulative refund cap.
8. **"How can an employer or pier staff verify that a printed receipt or Lifeguard Certificate is not forged?"**
   - **Answer:** Both printable receipts (`account/receipt.php`, L217–L230) and lifeguard certificates (`trainee/certificate.php`, L121–L133) embed a QR code linking to `public/verify.php`, which queries MySQL live and displays verified status while masking full names via `maskGuestDisplayName()` (L28) for data privacy.
9. **"Why did you build a custom Brevo + SMTP mailer instead of using PHP's `mail()` function?"**
   - **Answer:** PHP's built-in `mail()` fails on local XAMPP and is blocked or flagged as spam on shared hosts. `includes/mailer.php` (L104–L204) supports Brevo's HTTPS API (works on port 443 even when SMTP ports are blocked) with automatic fallback to a zero-dependency `STARTTLS`/`SSL` Gmail SMTP client.
10. **"How do you track who changed a reservation, verified a payment, or issued a refund?"**
    - **Answer:** Every critical action writes an immutable record to `activity_logs` via `logActivity()` (`includes/functions.php`, L751–L792) with the user ID, action name, table, record ID, old/new JSON values, and IP address, viewable in `admin/activity_log.php`.
