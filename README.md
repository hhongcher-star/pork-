# 南马鲜肉批发 — Phase 1

PHP 8.2+ / MySQL homepage for a Malaysian wholesale business. No framework or Node.js backend is used. Chinese is the default. The project contains reusable PHP components, illustrative product data, a proposed database schema and intentionally inactive future pages/APIs.

## Local development

1. Install PHP 8.2+ with PDO MySQL and MySQL 8 or a compatible MariaDB version.
2. From this directory run `php -S localhost:8000` and open `http://localhost:8000/`. The Phase 1 homepage does not require a database connection.
3. Optionally create a database and import `database/schema.sql`, then `database/seed.sql`. Set `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` as server environment variables before using `database()` in future work. Never commit credentials. No admin account is seeded.
4. To rebuild CSS after editing, install Node.js **for development only**, run `npm ci`, then `npm run build:css`. The generated `assets/css/styles.css` is deployed; Node is not needed on the server.

## Hostinger shared hosting

1. Select PHP 8.2 or later and enable PDO MySQL in hPanel. Create a MySQL database and user; import schema and seed using phpMyAdmin if desired.
2. Upload the contents of this folder to `public_html` (or a subdirectory), including `.htaccess` and compiled CSS. Do not upload `node_modules`, development scripts or secrets. If installed in a subdirectory, set `BASE_PATH` in `config/app.php` to that directory, e.g. `/meat`.
3. Set database credentials in server environment variables if supported. Otherwise store a separate secrets file **outside** `public_html` and adapt `config/database.php` to read it. Never place credentials in a publicly accessible file. Keep the supplied Apache restrictions enabled; verify direct access to `/config/`, `/includes/`, `/database/`, `/components/`, hidden files and development files returns 403. On non-Apache servers configure equivalent restrictions before deployment.
4. Enable HTTPS and verify pages, links and WhatsApp on desktop and mobile. Lucide icons are loaded from a pinned CDN and require network access. The layout and content still load if the CDN is unavailable.

## Phase 1 boundaries

The homepage uses sample data in `includes/functions.php`; the database is not connected to the UI. Product and factory images are AI-generated illustrations and some category cards reuse images; replace them with approved accurate photos before launch. Business description, location and operating claims require confirmation. Catalogue products have illustrative RM prices in includes/functions.php; replace them with approved prices before launch. Minimum order quantities are not yet defined. The sample catalogue products can be added to a PHP-session cart, adjusted in 0.1 kg increments, removed, with a calculated sample total. This is a demonstration cart, not an order or payment; quantities are not minimum order commitments. Cart contents last only for the browser session. Accounts, checkout, payments, automated notifications and admin are not yet operational. The cart endpoint supports CSRF-protected add, update, remove and clear requests; the other API placeholders return 501 and admin placeholders return 503. There are no upload endpoints.

Security foundations include escaped output, a PDO prepared-statement-ready connection, CSRF token helpers and session cookie settings. They do not constitute complete authentication or transaction security. Future implementation must add CSRF validation to every state-changing endpoint, server-side validation, `password_hash`/`password_verify`, session ID regeneration at login, authorization on every admin endpoint, rate limiting, secure server-side upload validation and storage outside the executable web root, and appropriate transaction and payment controls. Review the schema and security before handling customer data or orders.

## Icon credits

- Pig icon by [Skoll / Game-icons.net](https://game-icons.net/1x1/skoll/pig.html), licensed under [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/). Used unchanged.
- WhatsApp mark from [Simple Icons](https://simpleicons.org/); brand logos remain subject to their respective trademark owners.
- Interface icons from [Lucide](https://lucide.dev/).
