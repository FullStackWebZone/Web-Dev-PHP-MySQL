# Bazaarly - Multi-Vendor E-Commerce (PHP + MySQL)

Final project for *Web Dev with PHP/MySQL* (Tutedude).

## How to run (XAMPP)
1. Copy this folder into `C:\xampp\htdocs\` so the path is `htdocs/bazaarly`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin -> *Import* -> choose `database.sql` (it creates the `bazaarly` database).
4. If your folder name or MySQL password is different, edit `db.php` (`BASE_URL`, `$db_pass`).
5. Open http://localhost/bazaarly/
6. Live URL: https://bazaarly-store.infinityfree.io/index.php

Make sure the `uploads/` folder is writable.

## Demo logins
| Role | Login | Password |
|------|-------|----------|
| Admin | http://localhost/bazaarly/admin/ - `admin` | `admin123` |
| Vendor | `vendor@bazaarly.test` (normal login page) | `vendor123` |
| Customer | `user@bazaarly.test` | `user123` |

Coupons to try: `WELCOME10` (10%, min Rs.500) and `FLAT100` (Rs.100 off, min Rs.1000).

## Folder structure
```
db.php                 database connection + config
database.sql           tables + sample data
includes/              header/footer, helper functions, language file
index, product, cart, checkout, search, profile, contact, login, signup...   customer pages
admin/                 admin panel
vendor/                vendor panel
api/                   REST API (token based)
uploads/               product / banner images
```

## Features checklist
- Dynamic homepage (banners, featured, categories, latest, recently viewed)
- Product page with variations (size / colour), stock, reviews, Q&A, wishlist
- Cart (add / update / remove), coupons, checkout with validation
- Payments: Cash on delivery, Razorpay (test), Stripe (test)
- Register / login / logout, hashed passwords, roles (customer, vendor, admin)
- Profile: orders (cancel pending), wishlist, edit details, change password
- Search with filters (category, price, rating), sorting, pagination
- Contact form (saved in DB + email), newsletter signup
- Multi-currency (INR/USD/EUR) and English/Hindi switch
- Admin: dashboard charts, products (CRUD + CSV import/export), categories, vendors approval,
  orders + status change, users, coupons, banners, reports (CSV / print to PDF), settings (SEO, theme), review moderation, newsletter sender, user role change
- Vendor: dashboard, product CRUD (only own products), orders, answer customer questions
- Security: PDO prepared statements, password_hash, CSRF tokens, output escaping, upload checks,
  session_regenerate_id on login
- SEO: meta tags from settings, friendly product URLs (`/product/3/name`), `sitemap.xml`, `robots.txt`

## Payment gateways
If the keys in `db.php` are still the placeholders (`XXXX`), checkout uses a built-in **demo payment page**
(test card `4242 4242 4242 4242`) so the full flow can be tested without an account. Once you put real test keys,
the real Razorpay / Stripe pages are used automatically.

Put your own **test** keys in `db.php` (`RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `STRIPE_SECRET_KEY`).
cURL must be enabled in `php.ini` (it is by default in XAMPP).

## API
1. Get a token: `POST /bazaarly/api/token.php` with JSON `{"email":"user@bazaarly.test","password":"user123"}`
2. Send it as header `Authorization: Bearer <token>`

| Endpoint | Method | Notes |
|----------|--------|-------|
| `/api/products.php` | GET | list, `?q=`, `?category=`, `?page=`; `?id=1` for one product |
| `/api/products.php` | POST / DELETE | vendor token only |
| `/api/orders.php` | GET | my orders |
| `/api/orders.php` | POST | place COD order (JSON body, see comment in file) |

## Emails
PHP `mail()` needs sendmail set up on XAMPP, so every email is also written to `mail_log.txt`
so you can see what would be sent.

## Not done / ideas
- Live chat (the product Q&A system is included instead)
- Third-party email marketing service (the admin can send newsletters via PHP mail() from Admin -> Newsletter)
