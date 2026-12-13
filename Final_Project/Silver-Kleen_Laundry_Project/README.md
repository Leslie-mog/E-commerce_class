# Silver Kleen Laundry & Dry Cleaning

Vanilla PHP/MySQL MVC ecommerce project for the CS442 final project.

## Setup

1. Start XAMPP Apache and MySQL.
2. Import `database/silverkleen.sql` in phpMyAdmin.
3. Open `http://localhost/silver-kleen/`.

Database credentials are in `core/db_cred.php`. The SQL file does not create or select a database; import it into the database already supplied by the school server. Every project table is prefixed with `sk_`.

## Test accounts (for the examiner)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@silverkleen.com` | `Admin@1234` |
| Customer | `kwame@example.com` | `Customer@1234` |

## Main features

- **Customers:** browse services, search (matched literally), filter by any category, sort by price or name; guest basket that is kept after registering and signing in; checkout with drop-off date (Mon–Sat, up to 60 days ahead) and time slot; Paystack or pay-at-counter; order tracking in *My orders*.
- **Admin:** order dashboard with stats, status filter and search; update order status; add/rename/delete categories; add/edit/delete services with images; homepage hero images/video.
- **One door:** registering never signs you in; every account enters through the login page.
- **Deletion rules:** a category that still has services cannot be deleted (move or delete them first). A service that appears in past orders cannot be deleted (order history stays correct); otherwise it is removed from all baskets and its image is deleted.
- **Validation in three layers:** HTML attributes, JavaScript (inline messages, js/validate.js) and PHP (core/core.php, core/booking.php, core/service_form.php). Whitespace is trimmed and collapsed everywhere; whitespace-only values are rejected. Everything works with JavaScript turned off.
- **Security:** prepared statements everywhere, CSRF tokens on every form, bcrypt passwords, session id regenerated at login, HttpOnly/SameSite cookies, login attempt throttling, server-side Paystack verification (amount, currency, one use per reference), output escaping, no directory listings (.htaccess plus an index.php in every folder), internal folders and the .sql dump blocked from the browser.

## Structure

- `core/` — database and security helpers
- `classes/` — prepared-statement models
- `controllers/` — model-to-view mediation
- `actions/` — thin form and payment handlers
- `views/` — PHP/HTML templates
- `css/` and `js/` — visual and client-side behavior

Set `PAYSTACK_SECRET_KEY` and `PAYSTACK_PUBLIC_KEY` in the server environment for live server-side verification.

### Ashesi deployment

Database credentials are stored in `core/db_cred.php`.
Do not expose Paystack secret keys in public HTML or JavaScript.

## Landing page media

Admins manage hero images and an optional hero video at `views/admin/media.php`. Files are stored in `images/hero/` (must be writable by PHP) and listed in the `sk_site_media` table, which is created automatically. Videos larger than the server's `upload_max_filesize` / `post_max_size` are rejected with a clear message; raise both in `php.ini` or `.user.ini` if you need bigger uploads.
