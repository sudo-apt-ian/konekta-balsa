# Phase 3: Authentication, Role Guards, Login Throttling & Profile Management Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Harden authentication with brute-force login throttling, password reset tokens, role-specific profile initialization, and a full-featured profile & password management module for all 5 roles.

**Architecture:** Extend `includes/auth.php` with stateless/PDO-backed authentication services (`isLoginThrottled`, `recordLoginAttempt`, `createPasswordResetToken`, `consumePasswordResetToken`, `updateUserProfile`, `updateUserPassword`), wire them into `public/login.php`, `public/register.php`, `public/forgot_password.php`, `public/reset_password.php`, and `guest/profile.php` (plus `account/profile.php`), and verify with `tests/phase3_auth_test.php`.

**Tech Stack:** PHP 8.2 PDO, bcrypt (`password_hash` / `password_verify`), SHA-256 reset tokens (`password_resets`), Bootstrap 5 + Lagoon Editorial CSS.

**Spec:** `C:\Users\Ian\.gemini\antigravity\brain\ad00b548-1492-44c1-99cc-a970a73b224a\phase1_report.md` (§3 & §6 Phase 3)

## Global Constraints

- Never store plaintext passwords or plaintext password reset tokens in MySQL.
- Lock an account or IP for 15 minutes after 5 failed login attempts within 15 minutes.
- Self-registration is restricted to `guest`, `trainee`, and `researcher` (never `admin` or `staff`).
- Every form must validate `validateCSRFToken()`.

## Review Focus

1. **Privilege escalation on registration:** Submitting `role=admin` or `role=staff` to `public/register.php` must fall back to `guest`.
2. **Brute-force lockout enforcement:** Even if the 6th attempt supplies the correct password while locked out, login must be denied until the 15-minute lockout expires or is reset via password reset.
3. **Password reset token replay:** Reusing an already consumed (`used_at IS NOT NULL`) or expired (`expires_at <= NOW()`) reset token must fail.
4. **Role-specific profile persistence:** Updating trainee or researcher extended profile fields must `INSERT ... ON DUPLICATE KEY UPDATE` into `trainee_profiles` / `researcher_profiles`.
5. **Current password verification on password change:** Changing a password from the profile page must reject an incorrect current password.

---

### Task 1: Extend `includes/auth.php` with Throttling, Password Reset & Profile Services

**Files:**
- Modify: `includes/auth.php`

- [ ] **Step 1: Implement `isLoginThrottled()`, `recordLoginAttempt()`, `authenticateUser()`, `createPasswordResetToken()`, `consumePasswordResetToken()`, `getExtendedProfile()`, `saveUserProfile()`, and `changeUserPassword()` in `includes/auth.php`**

---

### Task 2: Upgrade `public/login.php`, `public/register.php`, `public/forgot_password.php`, and `public/reset_password.php`

**Files:**
- Modify: `public/login.php`
- Modify: `public/register.php`
- Create: `public/forgot_password.php`
- Create: `public/reset_password.php`

- [ ] **Step 1: Update `public/login.php` to use `authenticateUser()`, display lockout messages, link to `forgot_password.php`, and provide a 1-click Academic Evaluation Role Switcher**
- [ ] **Step 2: Update `public/register.php` to check `registration_enabled` and initialize `trainee_profiles` / `researcher_profiles`**
- [ ] **Step 3: Create `public/forgot_password.php` and `public/reset_password.php`**

---

### Task 3: Build Complete User Profile, Extended Role Profile & Password Management (`guest/profile.php` & `account/profile.php`)

**Files:**
- Modify: `guest/profile.php`
- Create: `account/profile.php`

- [ ] **Step 1: Replace read-only `guest/profile.php` with complete personal profile editor, avatar upload, role-specific trainee/researcher profile fields, password change form, and booking/enrollment/research history summary**
- [ ] **Step 2: Create `account/profile.php` forwarding to `guest/profile.php` so both `/account/profile.php` and `/guest/profile.php` work seamlessly across all roles**

---

### Task 4: Automated Phase 3 CLI Test Suite (`tests/phase3_auth_test.php`)

**Files:**
- Create: `tests/phase3_auth_test.php`

- [ ] **Step 1: Write and run `tests/phase3_auth_test.php` to verify login throttling, lockout behavior, password reset lifecycle, profile updates, and password change validation**

