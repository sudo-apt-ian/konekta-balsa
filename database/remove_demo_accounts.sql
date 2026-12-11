-- ============================================================
-- WAVERESERVE — Disable Seeded Demo Accounts (PRODUCTION)
-- ============================================================
-- The deployment dumps (konekta_balsa_db.sql, hostinger_deploy.sql,
-- infinityfree_deploy.sql, railway_deploy.sql) contain demo accounts with
-- publicly documented passwords (@konekta.test / Admin123! etc.).
--
-- Run this file on the production database AFTER you have created/secured
-- the real administrator account, and BEFORE the site goes public.
--
-- Import:
--   mysql -u USER -p DBNAME < database/remove_demo_accounts.sql
-- ============================================================

-- 1) Disable every demo NON-admin account and invalidate its password.
UPDATE `users`
SET `is_active`         = 0,
    `password_hash`     = '$2y$10$demodisableddemodisableddemodisableddemodisableddemodi',
    `locked_until`      = DATE_ADD(NOW(), INTERVAL 100 YEAR),
    `failed_login_count` = 999
WHERE `email` LIKE '%@konekta.test'
  AND `role` <> 'admin';

-- 2) Also clear demo login-attempt history for those addresses.
DELETE FROM `login_attempts` WHERE `email` LIKE '%@konekta.test';

-- 3) LAST STEP — only after the real admin has a new email and password:
--    disable the seeded demo administrator too.
-- UPDATE `users`
-- SET `is_active`         = 0,
--     `password_hash`     = '$2y$10$demodisableddemodisableddemodisableddemodisableddemodi',
--     `locked_until`      = DATE_ADD(NOW(), INTERVAL 100 YEAR),
--     `failed_login_count` = 999
-- WHERE `email` = 'admin@konekta.test';

-- 4) Verify no active demo accounts remain (should return 0 rows):
SELECT `id`, `email`, `role`, `is_active`
FROM `users`
WHERE `email` LIKE '%@konekta.test' AND `is_active` = 1;
