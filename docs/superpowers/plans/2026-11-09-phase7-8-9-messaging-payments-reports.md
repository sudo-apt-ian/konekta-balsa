# Phases 7, 8 & 9: Messaging, Notifications, Payments & Reports Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Implement Modules 10, 11, 12, and 13 (`guest/messages.php`, `staff/messages.php`, `admin/messages.php`, `account/notifications.php`, `account/pay.php`, `admin/payments.php`, `admin/reports.php`) and verify with automated test suites.

---

### Task 1: Phase 7 — Threaded Messaging & Notifications (Modules 10 & 11)
- `guest/messages.php`: Client inbox & thread view for Guest, Trainee, and Researcher roles.
- `staff/messages.php`: Staff inbox & thread reply console.
- `admin/messages.php`: Admin thread management, staff assignment, and reply console.
- `account/notifications.php`: Notification center with mark-single-read and mark-all-read actions.

### Task 2: Phase 8 — Online Payment & Down Payment Management (Module 12)
- `account/pay.php`: Client payment submission supporting Reservation, Training Enrollment, and Research Fee targets, offering both Real Receipt Remittance (`is_demo = 0`) and clearly labeled Evaluation Demo Mode (`is_demo = 1`).
- `admin/payments.php`: Admin payment verification, rejection, and refund ledger synchronizing `reservations`, `trainee_enrollments`, and `research_reservations`.

### Task 3: Phase 9 — Reports & Analytics with CSV Export & Print View (Module 13)
- `admin/reports.php`: Date-range analytics for Verified Real Revenue vs. Demo Volume, Cottage Occupancy, Lifeguard Schooling & Certifications, and Marine Research Station activity, plus `?export=csv` download and print view.

