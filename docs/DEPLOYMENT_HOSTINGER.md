# WaveReserve — Hostinger Deployment Checklist

Practical, verified steps for a shared-hosting (Hostinger hPanel) deploy.
Companion to `database/README.md`.

---

## 1. Files to upload

Upload the application (project root) into `public_html/` (or a subfolder —
the app auto-detects `BASE_URL`).

**Do NOT upload:**

- `konekta_balsa_hostinger.zip` (or any `.zip`/archive) — `.htaccess` now blocks
  archive downloads, but never ship a source archive to the web root.
- `scratch/` — local diagnostic scripts.
- `tests/` — harness scripts.
- `vercel.json` — only relevant to Vercel deployments.
- `config/db_credentials.php` from a dev machine (upload your production copy instead).

`config/`, `includes/`, `database/`, `docs/`, `tests/`, `scratch/`, and
`design-system/` are additionally blocked by `.htaccess`.

---

## 2. Database

Import in this order (see `database/README.md`):

1. `database/hostinger_deploy.sql` (or `konekta_balsa_db.sql` + migrations)
2. `database/update_business_info.sql`
3. `database/migration_add_maya.sql` (only if the dump predates Maya)
4. **Do not** import `database/seed.sql` on production.

Then remove the seeded demo accounts:

```bash
mysql -u USER -p DBNAME < database/remove_demo_accounts.sql
```

The deploy dumps ship `@konekta.test` users with published passwords. Secure the
real administrator account (new email + strong password) **before** the site is
publicly reachable.

---

## 3. Database credentials

Copy `config/db_credentials.sample.php` to `config/db_credentials.php`, or set
environment variables in hPanel → Advanced → PHP Configuration:

| Variable | Example |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `u123456789_waverserve` |
| `DB_USER` | `u123456789_dbuser` |
| `DB_PASS` | *(strong password)* |

`config/db_credentials.php` is git-ignored. If `DB_PASS` is empty in production,
the app refuses to start with an actionable message.

Verify: browse to the site — if the DB connection fails, check
`error_log` / hPanel error logs (errors are not shown in the browser).

---

## 4. Environment variables

Add these in hPanel → Advanced → PHP Configuration (or uncomment the `SetEnv`
lines at the top of `.htaccess`):

```
APP_URL   = https://yourdomain.com
MAIL_FROM = no-reply@yourdomain.com
```

- `APP_URL` is used to build password-reset links. Without it the app falls back
  to the request host (works, but logs a warning and is less safe).
- `MAIL_FROM` must be a mailbox/domain you control, or `mail()` may be rejected.
- Test "Forgot password" end-to-end after deploy.

---

## 5. Permissions

| Path | Permission |
|---|---|
| `uploads/` and subfolders | `755` (writable by PHP) |
| `uploads/.htaccess` | uploaded, restricts script execution |
| `uploads/payments/.htaccess`, `uploads/research/.htaccess` | uploaded, deny direct access |
| Everything else | `644` files / `755` folders |

Payment proofs and research documents are served only through
`api/file.php`, which checks ownership/role.

---

## 6. `.htaccess` verification (after deploy)

```bash
# Must return 403
curl -I https://yourdomain.com/config/db_credentials.php
curl -I https://yourdomain.com/database/hostinger_deploy.sql
curl -I https://yourdomain.com/scratch/check_hostinger_readiness.php
curl -I https://yourdomain.com/konekta_balsa_hostinger.zip

# Must return your 404 page and status 404
curl -I https://yourdomain.com/this-page-does-not-exist
```

Also confirm:

- HTTPS redirects work (HTTP → HTTPS).
- Security headers are present (`X-Frame-Options`, `X-Content-Type-Options`, HSTS over HTTPS).
- `Options -Indexes` prevents directory listing.
- PHP errors go to the log, not the screen.

---

## 7. Post-deploy smoke test

- [ ] Register a guest account; log in and out.
- [ ] Create a cottage reservation (future dates) — availability quote and totals correct.
- [ ] Submit a payment with a screenshot; admin verifies it.
- [ ] Print a receipt (print preview hides navigation/buttons).
- [ ] Submit a Floating Classroom inquiry; confirm the admin notification.
- [ ] Trigger "Forgot password" for a real mailbox and complete the reset.
- [ ] Confirm `/admin/`, `/staff/`, etc. reject the wrong roles.
- [ ] Confirm no `@konekta.test` account can sign in.
- [ ] Confirm `admin@konekta.test` has been replaced or disabled.

---

## 8. Ongoing

- Keep `config/db_credentials.php`, `.env`, and archives out of git.
- Back up the database before running any migration.
- Rotate the DB password if it was ever committed or shared.
