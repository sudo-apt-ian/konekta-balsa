# Phase 6: Reservation, Lifeguard Schooling & Research Modules Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Complete Modules 6, 7, 8, and 9 across Guest, Trainee, Researcher, Staff, and Admin roles with atomic database transactions, status history tracking, add-on water activities, skill assessments, certificate issuance, and research document uploads.

**Architecture:** Server-rendered PHP 8.2 + MySQL PDO transactions (`SELECT ... FOR UPDATE`), shared Lagoon Editorial layouts (`includes/admin_header.php` for Admin, `includes/header.php` for Staff/Guest/Trainee/Researcher).

---

### Task 1: Module 6 — Cottage Reservations & Add-On Water Activities (`guest/cottages.php`, `guest/reservations.php`, `guest/dashboard.php`, `admin/reservations.php`, `staff/reservations.php`, `staff/dashboard.php`)
- Support `booking_type` (`overnight` / `day_use`) and optional `water_activities` add-ons (`reservation_activities`).
- Record every status transition in `reservation_status_history`.
- Allow guest cancellation when eligible.

### Task 2: Modules 7 & 8 — Lifeguard Training Programs, Schedules, Enrollments, Assessments & Certificates (`admin/training.php`, `admin/enrollments.php`, `staff/training.php`, `trainee/dashboard.php`, `trainee/enrollments.php`, `trainee/certificate.php`)
- Admin CRUD for `training_programs` and `training_schedules`.
- Atomic trainee enrollment with `FOR UPDATE` capacity check and `syncScheduleEnrolledCount()`.
- Instructor/Admin grading (`enrollment_assessments`) and certificate generation (`certificates` + printable `trainee/certificate.php`).

### Task 3: Module 9 — Thesis & Research Reservations (`admin/research.php`, `researcher/dashboard.php`, `researcher/projects.php`)
- Researcher project submission (`generateResearchCode()`) + document uploads (`research_documents`).
- Admin review, fee assignment, cottage/station assignment, approval/rejection, and notifications.

### Task 4: Verification Test Suite (`tests/phase6_modules_test.php`)
- Verify cottage reservation creation (overnight + day-use + water activity add-on), overlap rejection, status transition history, trainee enrollment capacity enforcement, skill assessment + certificate issuance, and research proposal + document creation.

