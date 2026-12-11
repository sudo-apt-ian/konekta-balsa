# Kuya Jessie's Floating Houses — Real Business Information Integration Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (or superpowers:subagent-driven-development) to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Integrate authentic business information, official contact channels, exact Google Maps location, Maya/GCash/BDO payment accounts, minimum ₱2,000 reservation fee logic, 10-section homepage layout, a dedicated Floating Classroom Science Program & School Inquiry module, and admin controls into KONEKTA BALSA without breaking existing features.

**Architecture:** Maintain existing procedural/OOP PHP backend structure with MySQL (PDO), Bootstrap 5, custom CSS design tokens, and prepared statements. System settings in `system_settings` table become the single source of truth for business metadata. Educational inquiries are isolated in a dedicated `educational_inquiries` table linked to admin review and messaging. Reservation fee rules adapt from percent-only to minimum ₱2,000 deductible deposit.

**Tech Stack:** PHP 8.2+, MySQL 8.0 / MariaDB, Bootstrap 5.3, Bootstrap Icons, HTML5, CSS3, JavaScript (Fetch API).

**Spec:** Client requirement prompt "REAL BUSINESS INFORMATION into my existing KONEKTA BALSA web application" for **Kuya Jessie's Floating Houses**.

## Global Constraints

- **Business Name:** Kuya Jessie's Floating Houses
- **Address:** Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines.
- **Contact Numbers:** `0949 323 3940` and `0956 886 3232` (clickable `tel:` links).
- **Google Maps Link:** `https://maps.app.goo.gl/chSz7puER567gU2k7` (never invent or substitute coordinates).
- **GCash Account:** Recipient `JESIDERIO D`, Number `0949 323 3940`.
- **Maya Account:** Name `Jesiderio Fronda Delos Reyes`, Number `0949 323 3940`.
- **BDO Bank Account:** Name `JESIDERIO FRONDA DELOS REYES`, Account Number `011820038414`.
- **Reservation Fee:** Minimum ₱2,000 (deductible from final billing, remaining balance paid on-site during registration or upon request).
- **Reservation Confirmation Rule:** Never mark paid/confirmed on submission; requires admin review and payment verification. Reference codes must be generated.
- **Floating Houses:** Query directly from MySQL `cottages WHERE status = 'available'`. Never invent cottage names.
- **Floating Classroom Science Program:** Calatagan Reef Patrollers Volunteers Floating Classroom Science Program at Labunusan Mangrove Forest Park (Brgy. Gulod, Calatagan, Batangas, ~75 hectares). Kept separate from ordinary cottage reservations.
- **Backward Compatibility:** All existing 198 automated test assertions in `tests/run_all_tests.php` must remain valid and passing.

## Review Focus

1. **Reservation Fee Boundary:** If cottage subtotal is less than ₱2,000 (e.g. promotional day-use), the reservation fee should not exceed the total amount; otherwise minimum ₱2,000 applies.
2. **Children Inclusion:** Reservation guest count field must explicitly state and validate that children below 5 years old are counted toward total guests.
3. **Exact Map Link:** All map buttons and cards must link to `https://maps.app.goo.gl/chSz7puER567gU2k7` with `target="_blank" rel="noopener noreferrer"`.
4. **Educational Inquiry Separation:** Inquiries for the Floating Classroom Science Program must not collide with regular cottage reservations in MySQL or UI queues.
5. **Payment Security:** No banking credentials stored; payment submissions require reference number and/or receipt upload; verification status defaults to `pending` until admin approval.

---

## File Structure Overview

### Database & Configuration
- `database/update_business_info.sql`: Migration script to insert/update real business settings, Maya fields, minimum reservation fee, and create `educational_inquiries` table.
- `database/seed.sql`: Update operational seed data to reflect real Calatagan, Batangas business details and settings.
- `config/constants.php`: Add `PAYMENT_METHODS['maya']`, update `APP_NAME`, `APP_DESCRIPTION`.

### Core Functions & Services
- `includes/functions.php`: Update `calculateDownPayment()` or reservation fee calculation helper to enforce minimum ₱2,000 reservation fee logic deductible from final bill.

### Layouts & Navigation
- `includes/header.php`: Ensure site title and meta tags reflect Kuya Jessie's Floating Houses.
- `includes/navbar.php`: Add direct link to Floating Classroom Science Program (`public/floating-classroom.php`).
- `includes/footer.php`: Update with complete Calatagan address, both clickable phone numbers, Google Maps "Get Directions" link, and location pin.

### Public Pages
- `index.php`: Reorganize and enhance public homepage to strictly render the 10 requested sections in order.
- `public/contact.php`: Update with complete Calatagan address, both clickable phone numbers, prominent Google Maps link with pin and "Get Directions" button.
- `public/floating-classroom.php`: Dedicated public page for the Calatagan Reef Patrollers Volunteers Floating Classroom Science Program at Labunusan Mangrove Forest Park with curriculum breakdown and the inquiry form.
- `public/cottage.php` & `public/cottages.php`: Update quote calculators and reservation rules (₱2,000 min fee, deductible, children included).

### Guest Reservation Flow
- `guest/cottages.php`: Update reservation form with required fields (Full Name, Phone Number, FH selector, Reservation Date, Check-in/Check-out times, Guest count including children under 5, Mode of Down Payment) and minimum ₱2,000 fee logic.

### Payment & GCash Interface
- `account/pay.php`: Update payment interface to support GCash (`JESIDERIO D` / `0949 323 3940`), Maya (`Jesiderio Fronda Delos Reyes` / `0949 323 3940`), and BDO (`JESIDERIO FRONDA DELOS REYES` / `011820038414`), with receipt upload and transaction reference number.
- `account/receipt.php`: Reflect official payment remittance instructions and deductible reservation fee notices.

### Admin Dashboard
- `admin/settings.php`: Ensure new settings (`site_phone_secondary`, `google_maps_url`, `min_reservation_fee`, `maya_account_name`, `maya_account_number`) are easily editable.
- `admin/inquiries.php`: Admin view to review educational inquiries from schools and universities, update inquiry status, and reply via messaging.
- `admin/payments.php`: Ensure Maya payments display with appropriate badges alongside GCash and BDO.

### Testing & Verification
- `tests/phase11_real_business_integration_test.php`: New comprehensive test suite asserting database settings, reservation fee logic, educational inquiry workflow, and payment details.
- `tests/run_all_tests.php`: Include the new test suite in full regression run.

---

### Task 1: Database Migration & System Settings Update

**Files:**
- Create: `database/update_business_info.sql`
- Modify: `database/seed.sql:1-233`
- Modify: `config/constants.php:120-135`
- Test: `tests/phase11_real_business_integration_test.php`

**Interfaces:**
- Consumes: `system_settings` table
- Produces: `educational_inquiries` table, updated `system_settings` entries (`site_name`, `site_address`, `site_phone`, `site_phone_secondary`, `google_maps_url`, `min_reservation_fee`, `gcash_account_name`, `gcash_account_number`, `maya_account_name`, `maya_account_number`, `bank_name`, `bank_account_name`, `bank_account_number`)

- [ ] **Step 1: Write migration script `database/update_business_info.sql`**
  Add statements to create `educational_inquiries` table with columns: `id`, `reference_code`, `school_name`, `contact_person`, `contact_number`, `email`, `participants_count`, `preferred_date`, `program_name`, `purpose_of_visit`, `additional_requirements`, `status`, `admin_notes`, `user_id`, `created_at`, `updated_at`.
  Add `INSERT ... ON DUPLICATE KEY UPDATE` for `system_settings` containing:
  - `site_name` = `Kuya Jessie's Floating Houses`
  - `site_address` = `Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines`
  - `site_phone` = `0949 323 3940`
  - `site_phone_secondary` = `0956 886 3232`
  - `google_maps_url` = `https://maps.app.goo.gl/chSz7puER567gU2k7`
  - `min_reservation_fee` = `2000.00`
  - `gcash_account_name` = `JESIDERIO D`
  - `gcash_account_number` = `0949 323 3940`
  - `maya_account_name` = `Jesiderio Fronda Delos Reyes`
  - `maya_account_number` = `0949 323 3940`
  - `bank_name` = `BDO Unibank`
  - `bank_account_name` = `JESIDERIO FRONDA DELOS REYES`
  - `bank_account_number` = `011820038414`

- [ ] **Step 2: Update `config/constants.php`**
  Add `'maya' => 'Maya'` to `PAYMENT_METHODS`.
  Update `APP_NAME` to `'Kuya Jessie\'s Floating Houses'`.

- [ ] **Step 3: Execute migration in MySQL**
  Execute `database/update_business_info.sql` against `konekta_balsa_db`.

- [ ] **Step 4: Verify settings via CLI script**
  Run verification command checking that all keys return exact expected values.

---

### Task 2: Reservation Fee Calculation Logic & Rules

**Files:**
- Modify: `includes/functions.php`
- Modify: `api/availability.php`
- Test: `tests/phase11_real_business_integration_test.php`

**Interfaces:**
- Consumes: `getSetting('min_reservation_fee', '2000.00')`
- Produces: `calculateReservationFee(float $totalAmount): float`

- [ ] **Step 1: Write test for reservation fee calculation**
  Assert that for a total of ₱7,600, reservation fee is ₱2,000 (minimum fee).
  Assert that for a total of ₱1,500, reservation fee is capped at ₱1,500 (total amount).
  Assert that reservation fee is deductible from the final billing.

- [ ] **Step 2: Implement `calculateReservationFee` in `includes/functions.php`**
  Function checks `getSetting('min_reservation_fee', '2000.00')`.
  `$minFee = (float)getSetting('min_reservation_fee', '2000.00');`
  `return min($totalAmount, max(0.0, $minFee));`

- [ ] **Step 3: Update `api/availability.php`**
  Replace strict percentage down payment with `calculateReservationFee($totalAmount)`. Include both `reservation_fee` and deductible balance in response.

- [ ] **Step 4: Run test to verify passes**

---

### Task 3: Shared Header, Footer, and Contact Page Integration

**Files:**
- Modify: `includes/header.php`
- Modify: `includes/navbar.php`
- Modify: `includes/footer.php`
- Modify: `public/contact.php`

**Interfaces:**
- Consumes: `getSetting('site_name')`, `getSetting('site_address')`, `getSetting('site_phone')`, `getSetting('site_phone_secondary')`, `getSetting('google_maps_url')`
- Produces: Clickable `tel:` phone links (`0949 323 3940` and `0956 886 3232`), Google Maps section with prominent "Get Directions" button linking to `https://maps.app.goo.gl/chSz7puER567gU2k7`, location pin icon beside address.

- [ ] **Step 1: Update `includes/footer.php`**
  - Display full address: `Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines.` with location pin icon `<i class="bi bi-geo-alt-fill text-danger me-2"></i>`.
  - Add clickable phone numbers: `<a href="tel:09493233940">0949 323 3940</a>` and `<a href="tel:09568863232">0956 886 3232</a>`.
  - Add prominent "Get Directions" button linking to `https://maps.app.goo.gl/chSz7puER567gU2k7`.
  - Add link to Floating Classroom Science Program.

- [ ] **Step 2: Update `includes/navbar.php`**
  - Add navigation item for "Floating Classroom" pointing to `public/floating-classroom.php`.

- [ ] **Step 3: Update `public/contact.php`**
  - Display exact business name, complete Sitio Bulihan address.
  - Location pin icon beside address.
  - Clickable phone links for both numbers (`tel:09493233940` and `tel:09568863232`).
  - Google Maps location section featuring an interactive/styled card, iframe embed (or responsive visual map card) and prominent button:
    `<a href="https://maps.app.goo.gl/chSz7puER567gU2k7" target="_blank" rel="noopener noreferrer" class="btn btn-primary"><i class="bi bi-geo-alt-fill me-2"></i>Get Directions</a>`
  - Practical arrival instructions for Sitio Bulihan, Brgy. Gulod, Calatagan.

- [ ] **Step 4: Verify pages render clean HTML with HTTP 200**

---

### Task 4: Public Homepage 10-Section Overhaul (`index.php`)

**Files:**
- Modify: `index.php`

**Interfaces:**
- Implements the exact 10 required homepage sections in order:
  1. Hero Section – Kuya Jessie's Floating Houses (headline, call-to-action, availability checker)
  2. About the Floating Houses (history, hospitality, Sitio Bulihan / Calatagan coastal setting)
  3. Floating Cottage Showcase (querying active cottages from MySQL `cottages` table, displaying capacities, prices, amenities)
  4. Water Activities (kayaking, snorkeling, boat rides)
  5. Floating Classroom Science Program (Calatagan Reef Patrollers Volunteers, Labunusan Mangrove Forest Park, 75 hectares, curriculum highlights)
  6. Reservation Process (Step-by-step: 1. Choose FH -> 2. Submit Reservation & ₱2,000 Fee -> 3. Admin Confirmation -> 4. On-site Check-in & Final Balance)
  7. Payment Methods (Official GCash, Maya, BDO details with instructions)
  8. Location and Google Maps (Prominent address card, pin icon, map visual, and "Get Directions" button)
  9. Contact Information (Clickable phone links, email, quick inquiry)
  10. Footer (Complete business info, operating hours, navigation links)

- [ ] **Step 1: Implement Section 1 (Hero) and Section 2 (About)**
  Reflect authentic name "Kuya Jessie's Floating Houses" and Calatagan mangrove/coastal lagoon atmosphere.

- [ ] **Step 2: Implement Section 3 (Cottage Showcase) and Section 4 (Water Activities)**
  Display real cottages from database with capacity, prices, and links to book.

- [ ] **Step 3: Implement Section 5 (Floating Classroom Science Program)**
  Feature the official copy:
  - "Unique educational experiences for all ages!"
  - Calatagan Reef Patrollers Volunteers Floating Classroom Science Program at Labunusan Mangrove Forest Park, located in Brgy. Gulod, Calatagan, Batangas.
  - Highlights: Environmental Education, Kayaking, Mangrove Appreciation, Seagrass Appreciation, Birdwatching, Watershed Science, Aquatic Communities, Botany, Hands-on Environmental Exploration (~75 hectares).
  - Prominent CTA: "Learn More & Submit School Inquiry" -> `public/floating-classroom.php`.

- [ ] **Step 4: Implement Section 6 (Reservation Process) and Section 7 (Payment Methods)**
  Clarify the 4-step reservation rule: Minimum ₱2,000 reservation fee, deductible from final billing, remaining balance on-site upon registration; admin confirmation required. Show official GCash (`JESIDERIO D`), Maya (`Jesiderio Fronda Delos Reyes`), and BDO (`JESIDERIO FRONDA DELOS REYES`) cards.

- [ ] **Step 5: Implement Section 8 (Location & Google Maps) and Section 9 (Contact Info)**
  Include Sitio Bulihan address, pin icon, "Get Directions" button opening `https://maps.app.goo.gl/chSz7puER567gU2k7`, and clickable phone numbers (`0949 323 3940` and `0956 886 3232`).

- [ ] **Step 6: Verify index page renders without syntax errors and all 10 sections are in place**

---

### Task 5: Floating Cottage Reservation Form Update

**Files:**
- Modify: `guest/cottages.php`
- Modify: `public/cottage.php`
- Modify: `includes/services/reservation_service.php`

**Interfaces:**
- Consumes: `cottages` table, `system_settings`
- Produces: Reservation record with reference code, down payment requirement of at least ₱2,000 (deductible), pending status.

- [ ] **Step 1: Update form fields in `guest/cottages.php`**
  Ensure the form includes all required fields:
  1. Full Name (prefilled from user profile or editable guest full name)
  2. Phone Number (prefilled from user profile or editable, with 11-digit PH validation)
  3. Floating House (FH dropdown populated directly from `SELECT id, name, capacity, base_price FROM cottages WHERE status = 'available'`)
  4. Reservation Date (Check-in Date)
  5. Check-in Time (defaulting to system check-in time e.g. 14:00, or selectable window)
  6. Check-out Time (defaulting to system check-out time e.g. 12:00, or selectable window)
  7. Number of Guests (clearly labeled: **Number of Guests (including children below 5 years old)**)
  8. Mode of Down Payment (GCash, Maya, BDO Bank Transfer, Cash on-site request)

- [ ] **Step 2: Update reservation creation logic**
  - Compute down payment required using `calculateReservationFee($totalAmount)` (minimum ₱2,000).
  - Explicitly document that fee is deductible from the final billing, and full payment is made on-site during registration or upon request.
  - Set `status` = `'pending'` and `payment_status` = `'unpaid'`. (Never automatically mark confirmed or paid).
  - Generate reference code (e.g. `KJ-YYMMDD-XXXX`).
  - Send notification to guest and admin.

- [ ] **Step 3: Update `public/cottage.php` detail booking widget**
  Ensure the rate summary highlights the minimum ₱2,000 reservation fee deductible from final bill, and links smoothly into `guest/cottages.php`.

- [ ] **Step 4: Verify submission and database integrity**

---

### Task 6: Payment Experience & GCash / Maya / BDO Portal

**Files:**
- Modify: `account/pay.php`
- Modify: `account/receipt.php`
- Modify: `admin/payments.php`

**Interfaces:**
- Consumes: Payment form submission
- Produces: Payment record in `payments` table with status `pending`, reference number, and uploaded proof of payment.

- [ ] **Step 1: Update `account/pay.php` Payment Options**
  - Add Maya to payment method radio options.
  - For **GCash**: Display Recipient: **JESIDERIO D**, Account Number: **0949 323 3940**. Provide clear step-by-step instructions to transfer the reservation fee (at least ₱2,000).
  - For **Maya**: Display Recipient: **Jesiderio Fronda Delos Reyes**, Account Number: **0949 323 3940**.
  - For **BDO Bank**: Display Bank: **BDO Unibank**, Account Name: **JESIDERIO FRONDA DELOS REYES**, Account Number: **011820038414**.
  - Display clear conditions:
    - Minimum reservation fee: ₱2,000.
    - Reservation fee is deductible from the final billing.
    - Full payment can be made on-site during registration or upon request.
    - Payments require administrator verification before confirmation.
  - Require transaction reference number and allow receipt image upload.

- [ ] **Step 2: Update `account/receipt.php`**
  - Display updated payment summary and reminder of on-site balance payment.

- [ ] **Step 3: Update `admin/payments.php`**
  - Display Maya badge / filter.
  - Support admin verification, rejection with reason, and proof receipt inspection.

- [ ] **Step 4: Verify payment submission creates pending payment record and notifies admin**

---

### Task 7: Floating Classroom Science Program & Inquiry Module

**Files:**
- Create: `public/floating-classroom.php`
- Create: `admin/inquiries.php`
- Modify: `includes/navbar.php`
- Modify: `includes/admin_header.php`

**Interfaces:**
- Consumes: `educational_inquiries` table, `message_threads` / `messages`
- Produces: School inquiry submission, admin notification, and inquiry management interface.

- [ ] **Step 1: Create `public/floating-classroom.php`**
  Dedicated public educational page featuring:
  - Header & Introduction: "Unique educational experiences for all ages! Education takes a giant leap forward with the Calatagan Reef Patrollers Volunteers Floating Classroom Science Program at Labunusan Mangrove Forest Park, located in Brgy. Gulod, Calatagan, Batangas."
  - 9 Learning Disciplines:
    1. Environmental Education
    2. Kayaking
    3. Mangrove Appreciation
    4. Seagrass Appreciation
    5. Birdwatching
    6. Watershed Science
    7. Aquatic Communities
    8. Botany
    9. Hands-on Environmental Exploration (~75 hectares)
  - Opportunities for Schools, Universities, and Organizations (programming, field camps, watershed science).
  - **Educational Program Inquiry Form** with required fields:
    - School / University Name
    - Contact Person
    - Contact Number
    - Email Address
    - Number of Participants
    - Preferred Date
    - Educational Program (e.g. Mangrove Ecology, Watershed Science, Aquatic Communities, Custom Camp)
    - Purpose of Visit
    - Additional Requirements
  - Server-side validation, CSRF protection, and insertion into `educational_inquiries` with generated inquiry reference code (e.g. `EDU-YYMMDD-XXXX`).
  - Automatic notification to admin.

- [ ] **Step 2: Create `admin/inquiries.php`**
  Admin inquiry management page allowing:
  - Filtering by status (`new`, `in_review`, `responded`, `confirmed`, `declined`).
  - Viewing full inquiry details (School, Contact person, Phone, Email, Participants, Date, Program, Purpose, Requirements).
  - Updating status and saving admin internal notes.
  - Initiating a direct message to registered user (if logged in) or providing quick email/phone response link.

- [ ] **Step 3: Add menu link in `includes/admin_header.php`**
  Add "Educational Inquiries" with badge count of new inquiries in admin navigation.

- [ ] **Step 4: Verify educational inquiry submission and admin management**

---

### Task 8: Admin Dashboard Integration & Settings Verification

**Files:**
- Modify: `admin/settings.php`
- Modify: `admin/dashboard.php`
- Test: `tests/phase11_real_business_integration_test.php`

**Interfaces:**
- Consumes: `system_settings`, `educational_inquiries`, `payments`, `reservations`
- Produces: Centralized dashboard counters and operational control over contact information, reservation fees, and educational requests.

- [ ] **Step 1: Update `admin/settings.php`**
  Ensure all settings groups display helpful labels and inputs:
  - General: Business Name, Address, Primary Phone (`0949 323 3940`), Secondary Phone (`0956 886 3232`), Google Maps URL (`https://maps.app.goo.gl/chSz7puER567gU2k7`).
  - Reservation: Minimum Reservation Fee (`2000.00`), Check-in Time, Check-out Time.
  - Payment: GCash Name (`JESIDERIO D`), GCash Number (`0949 323 3940`), Maya Name (`Jesiderio Fronda Delos Reyes`), Maya Number (`0949 323 3940`), BDO Name (`JESIDERIO FRONDA DELOS REYES`), BDO Account (`011820038414`).

- [ ] **Step 2: Update `admin/dashboard.php` metrics**
  Add counter for pending educational inquiries and pending payment verifications.

- [ ] **Step 3: Verify admin settings save and retrieve successfully**

---

### Task 9: Automated Test Suite & Regression Verification

**Files:**
- Create: `tests/phase11_real_business_integration_test.php`
- Modify: `tests/run_all_tests.php`

**Interfaces:**
- Consumes: Database, PHP files
- Produces: Test results with 0 failures

- [ ] **Step 1: Write `tests/phase11_real_business_integration_test.php`**
  Assert:
  - Business name is "Kuya Jessie's Floating Houses".
  - Address matches Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas.
  - Contact numbers `0949 323 3940` and `0956 886 3232` exist and have clickable `tel:` links.
  - Google Maps URL is exactly `https://maps.app.goo.gl/chSz7puER567gU2k7`.
  - Payment info (GCash: `JESIDERIO D`, Maya: `Jesiderio Fronda Delos Reyes`, BDO: `011820038414`).
  - Reservation fee logic enforces minimum ₱2,000 deductible deposit.
  - Educational inquiry can be inserted and queried with reference code.
  - Cottage list retrieves real available database cottages.
  - All modified PHP files pass `php -l` syntax linting.

- [ ] **Step 2: Run all tests via `tests/run_all_tests.php`**
  Ensure all test suites (Phases 2-11) pass with 100% success.

- [ ] **Step 3: Verification with curl against running localhost web server**
  Verify HTTP 200 responses on:
  - `http://localhost/Kuya%20Jessie%20Floating%20Houses/`
  - `http://localhost/Kuya%20Jessie%20Floating%20Houses/public/contact.php`
  - `http://localhost/Kuya%20Jessie%20Floating%20Houses/public/floating-classroom.php`
  - `http://localhost/Kuya%20Jessie%20Floating%20Houses/public/cottages.php`

