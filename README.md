# MediTrack — Medicine Inventory

A secure, responsive medicine inventory built with plain PHP 8.3, HTML, CSS and a small amount of JavaScript. It has no framework and no Composer dependencies.

The application runs on MySQL (XAMPP) locally and PostgreSQL (Render) in production. The database connection is selected through environment variables, and the same codebase supports both.

## Features

- Add, view, edit and delete medicines.
- Delete confirmation page; deletion is accepted by `POST` only.
- Search by name, generic name, category or description.
- Category filter, sorting and pagination.
- Summary cards for total medicines, low stock (10 or fewer), expiring within 30 days and expired.
- Server-side validation with inline field errors and an error summary.
- Success, error and info flash messages.
- Empty state for an empty inventory and for filters with no matches.
- Admin login with hashed password verification and login attempt throttling.
- Staff sign-up with bcrypt password hashes in the `users` table.
- Administrator approval of new staff accounts before they can sign in.
- Read-only guest access that can browse the inventory but cannot change it.
- Responsive, accessible healthcare-style interface.

Medicine fields: name, generic name, category, dosage, quantity, price in Philippine pesos, expiration date and description.

## Tech stack

- PHP 8.3 (tested locally on PHP 8.2.12; no 8.3-only syntax is used)
- PDO with prepared statements
- MySQL / MariaDB and PostgreSQL
- HTML5, modern CSS, vanilla JavaScript
- Apache in Docker for Render

## Project structure

```text
Medicine-Inventory/
├── app/
│   ├── auth.php                 Admin authentication and throttling
│   ├── bootstrap.php            Environment, errors, security headers, session
│   ├── config.php               Environment loader and category list
│   ├── csrf.php                 CSRF token creation and verification
│   ├── database.php             PDO factory for MySQL and PostgreSQL
│   ├── helpers.php              Escaping, URLs, icons, formatting, rendering
│   ├── medicine.php             Validation and medicine queries
│   ├── user.php                 Staff accounts, registration and password hashes
│   └── views/
│       ├── layouts/             App and login layouts
│       ├── partials/alerts.php  Flash message markup
│       ├── dashboard.php        Inventory list and summary cards
│       ├── login.php
│       ├── medicine-delete.php  Delete confirmation
│       ├── medicine-form.php    Shared create/edit form
│       ├── medicine-view.php
│       ├── register.php
│       └── users.php            Pending staff account approval
├── public/                      Apache document root
│   ├── .htaccess
│   ├── assets/css/style.css
│   ├── assets/js/app.js
│   ├── health.php               Render health check
│   ├── index.php                Inventory dashboard
│   ├── login.php
│   ├── logout.php
│   ├── medicine-create.php
│   ├── medicine-delete.php
│   ├── medicine-edit.php
│   ├── medicine-view.php
│   ├── register.php
│   └── users.php                Admin approval of staff accounts
├── database/
│   ├── mysql.sql                MySQL/MariaDB schema
│   ├── postgresql.sql           PostgreSQL schema
│   ├── seed-mysql.sql           Optional demo data
│   └── seed-postgresql.sql      Optional demo data
├── docker/
│   ├── apache-vhost.conf
│   ├── entrypoint.sh            Uses Render's PORT, default 10000
│   └── php.ini                  Production PHP settings
├── tools/
│   ├── db-init.php              Create schema and optional demo data
│   └── hash-password.php        Generate ADMIN_PASSWORD_HASH
├── tests/
│   └── smoke_test.php           HTTP smoke test for login and CRUD
├── Dockerfile
├── .env.example
├── .dockerignore
├── .gitignore
└── README.md
```

## Security

- Every database query uses PDO prepared statements. Sort columns and directions are whitelisted.
- All dynamic HTML output is escaped with `htmlspecialchars`.
- Every state-changing form includes a session CSRF token. Tokens are compared with `hash_equals`.
- Deletion requires a `POST` request, a valid CSRF token and an explicit confirmation.
- Server-side validation is authoritative; HTML validation is only a convenience.
- Passwords are stored as bcrypt hashes in the environment and verified with `password_verify`.
- Login attempts are throttled in the session.
- Sessions use `HttpOnly`, `SameSite=Lax`, strict mode and a regenerated ID after login.
- Security headers are sent: CSP, `X-Frame-Options`, `nosniff`, referrer policy and HSTS over HTTPS.
- `.env` is ignored by git, excluded from the Docker build context, and never committed.
- Error details are only shown when `APP_ENV=local`; production errors are logged instead.
- The Docker image turns off `expose_php` and PHP error display.

## Local setup with XAMPP

### 1. Start the services

Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 2. Put the project in a web-accessible folder (optional)

The easiest XAMPP route is to copy the `Medicine-Inventory` folder into `C:\xampp\htdocs\`, then open:

```text
http://localhost/Medicine-Inventory/public/
```

The application detects sub-folder URLs automatically.

You can also run the project from any folder with PHP's built-in server (the bundled XAMPP PHP works):

```powershell
cd C:\path\to\Medicine-Inventory
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

Then open `http://127.0.0.1:8000/`.

### 3. Create the database

Using phpMyAdmin:

1. Open `http://localhost/phpmyadmin`.
2. Create a database named `medicine_inventory` with collation `utf8mb4_unicode_ci`.
3. Select the database, open **Import**, and import `database/mysql.sql`.

Or use the command line:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS medicine_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 4. Create `.env`

```powershell
Copy-Item .env.example .env
```

Edit `.env`:

```dotenv
APP_ENV=local
APP_TIMEZONE=Asia/Manila

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=medicine_inventory
DB_USER=root
DB_PASSWORD=

ADMIN_USERNAME=doms212
ADMIN_PASSWORD_HASH=''
```

XAMPP's default MySQL user is `root` with an empty password. Change these values if your installation differs.

### 5. Create the admin password hash

Choose a password of at least 12 characters and generate its hash:

```powershell
C:\xampp\php\php.exe tools/hash-password.php "YourStrongPasswordHere"
```

Copy the printed hash into `.env`, wrapped in single quotes:

```dotenv
ADMIN_PASSWORD_HASH='$2y$10$...'
```

Single quotes prevent `$` characters from being interpreted. The plaintext password is never stored.

### 6. Create the schema (and optional demo data)

```powershell
C:\xampp\php\php.exe tools\db-init.php --seed
```

`--seed` inserts 14 demo medicines only when the table is empty. Omit it for a clean inventory. Running the command again is safe.

Alternatively, import `database/mysql.sql` (and optionally `database/seed-mysql.sql`) through phpMyAdmin.

### 7. Sign in

Open `http://localhost/Medicine-Inventory/public/` (or `http://127.0.0.1:8000/`) and sign in with `ADMIN_USERNAME` and the password you hashed.

## Environment variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_ENV` | `production` | Use `local` to display PHP errors while developing. |
| `APP_TIMEZONE` | `Asia/Manila` | Timezone used for expiry calculations and timestamps. |
| `DATABASE_URL` | empty | Full connection URL. When set, it takes priority over the `DB_*` values. |
| `DB_DRIVER` | `mysql` | `mysql` or `pgsql` when `DATABASE_URL` is not set. |
| `DB_HOST` | `127.0.0.1` | Database host. |
| `DB_PORT` | `3306` / `5432` | Database port. |
| `DB_NAME` | `medicine_inventory` | Database name. |
| `DB_USER` | `root` | Database user. |
| `DB_PASSWORD` | empty | Database password. |
| `DB_SSLMODE` | empty | Optional PostgreSQL SSL mode such as `require`. |
| `ADMIN_USERNAME` | empty | Admin login username. |
| `ADMIN_PASSWORD_HASH` | empty | Bcrypt hash from `password_hash`. Never store the plaintext password. |

`DATABASE_URL` accepts PostgreSQL URLs such as:

```text
postgresql://user:password@host:5432/database?sslmode=require
```

The `sslmode` query parameter is passed to libpq. MySQL URLs (`mysql://...`) are also supported.

## Deploy on Render

### 1. Create the PostgreSQL database

In Render, create a **PostgreSQL** instance in the same region you plan to use for the web service. Wait until it is available.

Open the database's **Connect** panel. Copy the **Internal Database URL** for a web service in the same region. It looks like:

```text
postgresql://user:password@host:5432/database
```

If you connect from outside Render, use the **External Database URL**, which normally needs `?sslmode=require`.

### 2. Create the web service

1. Push the project to GitHub after you have reviewed and approved it.
2. In Render, choose **New → Web Service**.
3. Connect the repository.
4. Select **Docker** as the environment. Render uses the included `Dockerfile`.
5. Choose a plan and region.
6. Set the health check path to:

```text
/health.php
```

7. Render provides a `PORT` variable (normally `10000`). The entrypoint configures Apache to listen on it. Do not hard-code the port.

The Docker image:

- Uses `php:8.3-apache`.
- Installs `pdo_mysql`, `pdo_pgsql` and `mbstring`.
- Serves only the `public/` directory.
- Listens on `$PORT` and exposes 10000 by default.
- Excludes `.env` from the build.

### 3. Set environment variables

In the Render web service, add:

```text
APP_ENV=production
APP_TIMEZONE=Asia/Manila
DATABASE_URL=<the Internal Database URL from step 1>
ADMIN_USERNAME=doms212
ADMIN_PASSWORD_HASH=<the hash printed by tools/hash-password.php>
```

Paste the hash exactly as printed, including the leading `$2y$`. There are no surrounding quotes in the Render dashboard.

Do not add the database password or admin password to the repository.

### 4. Database schema

The container runs `tools/db-init.php` before Apache starts. The script reads `DATABASE_URL`, connects to PostgreSQL and creates any missing `medicines` and `users` tables and indexes with `IF NOT EXISTS`. It retries briefly while Render starts the database and never drops or overwrites existing rows.

To add demo rows on a first deploy, run the seed command once from the Render **Shell**:

```powershell
php tools/db-init.php --seed
```

`--seed` only inserts when the table is empty. For a real clinic, skip it and add your own medicines.

If the shell is unavailable, run the same command from a machine that has `pdo_pgsql` enabled, with `DATABASE_URL` set to the external database URL. Using the built image also works:

```powershell
docker run --rm -e DATABASE_URL="postgresql://..." meditrack php tools/db-init.php
```

### 5. Verify

- Open the web service URL.
- Sign in with `ADMIN_USERNAME` and the password you hashed.
- Add a test medicine, refresh, edit it, then delete it.
- Open `https://your-service.onrender.com/health.php`. A healthy service returns:

```json
{"status":"ok","database":"ok","time":"..."}
```

If it returns HTTP 503, check the database URL, PostgreSQL status and the service logs.

### 6. Production checklist

- Change the admin password before sharing the URL.
- Keep `APP_ENV=production` so PHP errors are hidden.
- Use the internal database URL from a web service in the same region.
- Remove demo data if you used `--seed`.
- Enable automatic PostgreSQL backups on Render.
- Rotate the database password periodically.
- Review Render logs after the first deployment.

## Build and run the Docker image locally

```powershell
docker build -t meditrack .
docker run --rm -p 10000:10000 `
  -e APP_ENV=production `
  -e DATABASE_URL="postgresql://user:password@host:5432/database" `
  -e ADMIN_USERNAME=doms212 `
  -e ADMIN_PASSWORD_HASH='$2y$10$...' `
  meditrack
```

Then open `http://localhost:10000/`. The database must be reachable from the container. For Render, the platform provides the port and environment.

## Testing

The automated smoke test exercises the real HTTP endpoints and the real database. It covers:

- Health endpoint
- Unauthenticated redirect
- Login page, CSRF token and security headers
- Invalid login and valid login
- Summary card values against SQL
- Pagination, search, category filter and sorting
- Create, read, edit and delete
- Delete confirmation and POST-only deletion
- Server-side validation
- Missing and invalid CSRF tokens
- Stored XSS escaping
- SQL injection attempt
- Logout and session protection
- PHP warnings/notices in every response

Run it against a running server:

```powershell
C:\xampp\php\php.exe tests\smoke_test.php http://127.0.0.1:8000 admin "YourAdminPassword"
```

The third argument is the plaintext admin password, used only by the test. The test creates temporary rows and removes them; it does not delete demo data.

Lint every PHP file:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

The test suite was run successfully against MySQL/MariaDB in XAMPP: 75 checks passed.

Environment note: the MySQL path, Dockerfile and PostgreSQL schema/query code are included, but Docker and PostgreSQL could not be run on the build machine because Docker was unavailable and local PHP did not have `pdo_pgsql`. Run the smoke test once more against the deployed Render URL after the first deploy.

## Troubleshooting

**"Database connection failed"**

- Check that MySQL/PostgreSQL is running.
- Check `.env` values or Render environment variables.
- Confirm the database exists and the schema has been imported.
- Confirm the PHP installation has `pdo_mysql` or `pdo_pgsql` enabled.

**"Admin login is not configured"**

Set both `ADMIN_USERNAME` and `ADMIN_PASSWORD_HASH`, then restart the server or redeploy. Generate the hash with `php tools/hash-password.php`.

**"Session expired"**

The CSRF token was missing or stale. Reload the page and submit again. Make sure cookies are enabled and the site is opened at one consistent URL.

**Styles are missing**

Open the app through the `public/` directory, not the project root. The document root must be `Medicine-Inventory/public` for Apache or Docker.

**Render deployment is unhealthy**

- Check that the service listens on Render's `PORT`.
- Open the logs and look for database connection errors.
- Confirm `DATABASE_URL` and `ADMIN_*` are set in the web service, not only locally.
- Run `php tools/db-init.php` in the Render shell.

## Notes

- Delete operations are intentionally a two-step POST flow so they work without JavaScript and cannot be triggered by a link.
- The page has no external JavaScript dependencies. Fonts load from Google Fonts with a system-font fallback.
- The interface respects reduced-motion preferences and includes keyboard focus styles, skip links, labelled form controls and an accessible error summary.
- No GitHub push has been performed. Review the files first, then push when you are ready.

## License

This project is provided for the Medicine Inventory coursework and clinic use. Add a license before distributing it publicly.
