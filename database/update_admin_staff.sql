-- ============================================================
-- WAVERESERVE — Update Admin & Staff Accounts
-- ============================================================
-- Run this in InfinityFree phpMyAdmin (SQL tab) or local XAMPP
-- phpMyAdmin to set the official Admin and Staff logins.
-- Safely avoids duplicate-email errors if either Gmail was
-- previously registered as a test/guest account.
-- ============================================================

-- 1) Archive any conflicting rows using these emails on other IDs
UPDATE `users`
SET `email` = CONCAT('archived_', `id`, '_', `email`),
    `is_active` = 0
WHERE LOWER(`email`) = 'iancabral977@gmail.com'
  AND `id` <> 1;

UPDATE `users`
SET `email` = CONCAT('archived_', `id`, '_', `email`),
    `is_active` = 0
WHERE LOWER(`email`) = 'jedrickvillanueva363@gmail.com'
  AND `id` <> 2;

-- 2) Update Admin account (id = 1)
UPDATE `users`
SET `first_name`         = 'Ian',
    `last_name`          = 'Cabral',
    `email`              = 'iancabral977@gmail.com',
    `password_hash`      = '$2y$10$dpymio47wRPPI07jtzZIRuhD2VjPTdiMRB4mCXHNKUR3BQDTIyPvC',
    `role`               = 'admin',
    `is_active`          = 1,
    `failed_login_count` = 0,
    `locked_until`       = NULL
WHERE `id` = 1;

-- 3) Update Staff account (id = 2)
UPDATE `users`
SET `first_name`         = 'Jedrick',
    `last_name`          = 'Villanueva',
    `email`              = 'jedrickvillanueva363@gmail.com',
    `password_hash`      = '$2y$10$NuDpwLunGpN6ScdUJ8noM.uOaSIqOd7NUDmCQNkoc0xAdoXGT3ANS',
    `role`               = 'staff',
    `is_active`          = 1,
    `failed_login_count` = 0,
    `locked_until`       = NULL
WHERE `id` = 2;

-- 4) Verify both accounts
SELECT `id`, `first_name`, `last_name`, `email`, `role`, `is_active`
FROM `users`
WHERE `id` IN (1, 2)
ORDER BY `id`;
