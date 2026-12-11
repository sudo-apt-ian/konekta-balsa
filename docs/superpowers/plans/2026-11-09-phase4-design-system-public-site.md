# Phase 4: Design System ("Lagoon Editorial") & Public Website Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Establish the "Lagoon Editorial" design system across `MASTER.md`, `design.css`, `main.js`, shared layouts (`header.php`, `navbar.php`, `footer.php`), resort SVG illustrations, and all 6 public pages (`index.php`, `public/cottages.php`, `public/cottage.php`, `public/activities.php`, `public/training.php`, `public/research.php`) backed 100% by MySQL.

**Architecture:** Replace generic glassmorphism/hardcoded arrays with semantic CSS custom properties (`--kb-*`), Fraunces + Manrope typography, shared PHP layout includes, and PDO queries against `cottages`, `amenities`, `water_activities`, `training_programs`, `training_schedules`, `research_reservations`, and `system_settings`.

**Tech Stack:** HTML5, CSS3, Bootstrap 5.3.3, Vanilla JS (`KB` helper), PHP 8.2, MySQL.

**Spec:** `C:\Users\Ian\.gemini\antigravity\brain\ad00b548-1492-44c1-99cc-a970a73b224a\phase1_report.md` (§5 Visual Identity & §6 Phase 4)

---

### Task 1: Design System Master Doc, CSS Tokens, JS Guard & Resort SVG Illustrations

**Files:**
- Modify: `design-system/konekta-balsa/MASTER.md`
- Modify: `assets/css/design.css`
- Modify: `assets/js/main.js`
- Modify: `includes/functions.php` (`cottageImageUrl` & `avatarUrl` fallback resolution)
- Create: `assets/img/placeholders/default-cottage.svg`, `assets/img/placeholders/default-avatar.svg`
- Create: `assets/img/cottages/balsa-amihan.svg`, `balsa-habagat.svg`, `balsa-tala.svg`, `balsa-sinag.svg`, `balsa-alon.svg`

- [ ] **Step 1: Rewrite `design-system/konekta-balsa/MASTER.md` and `assets/css/design.css` with the Lagoon Editorial design system**
- [ ] **Step 2: Fix `flatpickr` guard in `assets/js/main.js` and create the SVG illustrations in `assets/img/`**

---

### Task 2: Upgrade Shared Layouts (`includes/header.php`, `includes/navbar.php`, `includes/footer.php`)

**Files:**
- Modify: `includes/header.php`
- Modify: `includes/navbar.php`
- Modify: `includes/footer.php`

- [ ] **Step 1: Fix SRI hash in `includes/header.php`, upgrade `includes/navbar.php` with role-aware navigation, notification/message badges, and POST logout, and wire `includes/footer.php` to `system_settings`**

---

### Task 3: Build Complete Public Website (`index.php`, `public/cottages.php`, `public/cottage.php`, `public/activities.php`, `public/training.php`, `public/research.php`)

**Files:**
- Modify: `index.php`
- Modify: `public/cottages.php`
- Create: `public/cottage.php`
- Create: `public/activities.php`
- Modify: `public/training.php`
- Create: `public/research.php`

- [ ] **Step 1: Rewrite `index.php` with live MySQL data, availability search bar, editorial cottage rows, 3 resort pillars, activities, and Plan Your Visit**
- [ ] **Step 2: Upgrade `public/cottages.php` (live date/guest/type filter + amenity tags) and create `public/cottage.php` (detail view + interactive rate calculator)**
- [ ] **Step 3: Create `public/activities.php`, upgrade `public/training.php` (with live schedule batches & slot counts), and create `public/research.php`**

---

### Task 4: Automated Phase 4 Verification (`tests/phase4_public_test.php`)

**Files:**
- Create: `tests/phase4_public_test.php`

- [ ] **Step 1: Run `tests/phase4_public_test.php` to verify all assets, helper URLs, and public page renders**

