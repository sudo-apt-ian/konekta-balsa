-- ============================================================
-- KONEKTA BALSA — Migration: Add Maya to payments.payment_method
-- ============================================================
-- Safe to run on existing databases. Run AFTER konekta_balsa_db.sql
-- and update_business_info.sql have been applied.
-- ============================================================

USE `konekta_balsa_db`;

ALTER TABLE `payments`
  MODIFY COLUMN `payment_method`
    ENUM('cash', 'gcash', 'maya', 'bank_transfer', 'demo')
    NOT NULL DEFAULT 'cash';

