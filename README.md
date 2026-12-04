# MediTrack — Medicine Inventory

A small, dependency-free medicine inventory built with PHP 8.3, PDO, HTML, CSS and vanilla JavaScript. It runs on MySQL/MariaDB under XAMPP and on PostgreSQL on Render.

## Dashboard and navigation

The signed-in area uses a dark teal sidebar with grouped navigation:

- **Overview:** Dashboard
- **Inventory:** All medicines, Add medicine (Staff/Admin), Low stock and Expiry alerts
- **Admin:** Accounts (Administrator only)
- **Sidebar footer:** signed-in username, role and sign-out

The dashboard shows the quick actions, medicine summary cards, an **Inventory by category** chart and the medicine list. The list has a **Table / Cards** switch; Table is the default. Low stock means 10 or fewer units. Expiry alerts include both expired medicines and medicines expiring within the next 30 days. These views keep search, category, sort and pagination links working.

On phones and tablets the sidebar becomes a slide-over menu with a backdrop, Escape-to-close and focus handling. The layout is responsive, keyboard accessible and uses labelled photos, status badges and empty/loading states.

## Roles and permissions

| Role | Created by | Can view, search and filter | Can add, edit and delete medicines | Can manage accounts |
| --- | --- | --- | --- | --- |
| **Admin** | Built-in `doms212` account; override with environment variables | Yes | Yes | Yes |
| **Staff** | The administrator, from **Accounts** or `tools/account.php` | Yes | Yes | No |
| **User** | Self-registration with **Create an account** | Yes | No | No |
| **Guest** | **Continue as guest** on the sign-in page | Yes | No | No |

Permissions are enforced on the server, not only by hiding buttons:

- `require_editor()` blocks Users and Guests from create, edit and delete endpoints.
- `require_admin()` blocks Staff and Users from the Accounts page.
- Self-registration always writes the `user` role. Any posted role field is ignored.
- Staff accounts can only be created through an administrator-only action.
- The single administrator is never stored in the `users` table.

Users and Guests may view medicine details and use search, category filters, sorting and pagination. Staff and Admin may create, update and delete records.

## Medicine photos and prices

- **Price** is stored as `DECIMAL(10,2)`, must be a number from `0.00` to `9,999,999.99`, and is displayed in Philippine pesos with two decimals, for example `₱12.50`.
- **Photos** are optional. Staff and Admin can upload or replace one in the add/edit form.
- Accepted formats are **JPG, PNG and WebP**, with a **2 MB** limit. Files are verified by their real MIME type, not only by the file extension.
- Photos are stored in `public/uploads/medicines/` with a generated filename; the database stores only that filename. No images are hotlinked from other websites.
- The list, card and detail views show the photo with alt text. A neutral placeholder is shown when there is no photo or the image fails to load.
- The inventory can be switched between **List** and **Cards** without losing search, category, sort or pagination settings.
- Running `tools/db-init.php` adds the optional `image` column to an existing database. Existing medicine records are not changed or deleted.

The medicines inserted by `--seed` are **demo records**. Their prices are placeholders for demonstration only, not real clinic pricing.

## Stock in/out log

Staff and Admin can record stock movements from the **Stock in / stock out** section on a medicine's detail page. Every movement stores the type, units, an optional reason, the signed-in username and a timestamp.

- Recording a movement and updating the medicine quantity happen in one database transaction, so the total and the history always match.
- Stock out is blocked when the requested units exceed the quantity in stock. Negative stock is never allowed.
- The detail page lists the newest 50 movements with the total units added and removed.
- Users and Guests see the history but cannot record movements; the endpoint enforces this with `require_editor()`.
- Running `tools/db-init.php` creates the `stock_movements` table on an existing database. No medicine rows are changed.

## Account creation and recovery

### Administrator

The application includes a built-in administrator:

| Field | Value |
| --- | --- |
| Username | `doms212` |
| Password | `domspogi212` |

The password is stored only as a bcrypt hash in `app/auth.php`. Change it before exposing the app publicly.

To add an environment-configured administrator, set both variables. The built-in login remains available:

```dotenv
ADMIN_USERNAME=<your admin username>
ADMIN_PASSWORD_HASH=<bcrypt hash from tools/hash-password.php>
```

Generate the hash locally:

```bash
php tools/hash-password.php "a strong password of at least 12 characters"
```

Put the printed hash in `.env` locally, or in the Render dashboard under **Environment**. Keep the hash private. If the variables are blank, only the built-in administrator can sign in. The application never creates, resets or changes the administrator password at startup.

To reset the administrator password:

1. Generate a new hash with `tools/hash-password.php`.
2. Replace `DEFAULT_ADMIN_PASSWORD_HASH` in `app/auth.php`, or set `ADMIN_PASSWORD_HASH` in `.env` or Render.
3. Restart/redeploy the service.

This works on Render without shell access.

### Staff

Only the administrator can create Staff accounts:

- Sign in as the administrator, open **Accounts**, and use **Create a staff account**.
- Or, locally with a shell:

```bash
php tools/account.php create-staff <username>
```

Staff accounts cannot be created by the public registration form, and a posted `role=staff` cannot elevate a self-registration.

### User

Anyone can choose **Create an account** on the sign-in page. The server creates an active `user` account and signs the person in immediately. There is no approval step.

### Guest

Choose **Continue as guest** on the sign-in page. Guest sessions are read-only and are not stored in the database.

### Old pending accounts

Registrations created by earlier versions started as `pending`. On startup and when `tools/db-init.php` runs, the application converts only rows whose role is exactly `pending` to `user`. This migration:

- does not touch existing admin, staff or user accounts;
- does not reactivate disabled accounts;
- does not delete any rows;
- does not reset any password.

An old pending account that signs in is also converted to `user` once.

### Reset a Staff or User password

- Sign in as the administrator, open **Accounts**, choose the account and set a new password.
- Or locally:

```bash
php tools/account.php reset-password <username>
```

The administrator password is not reset from the Accounts page. Use the built-in/override procedure above.

### On Render without paid shell access

1. Use the built-in administrator, or set `ADMIN_USERNAME` and `ADMIN_PASSWORD_HASH` in the Render service environment to override it.
2. Sign in as the administrator and open **Accounts**.
3. Create Staff accounts and reset Staff/User passwords there.
4. To reset the administrator password, generate a hash locally and update `ADMIN_PASSWORD_HASH` in Render, or replace `DEFAULT_ADMIN_PASSWORD_HASH` in the code.

No shell or paid plan is required for these steps.

## Environment variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_ENV` | `production` | Use `local` to show PHP errors during development. |
| `APP_TIMEZONE` | `Asia/Manila` | Timezone for expiry calculations and timestamps. |
| `DATABASE_URL` | empty | Render database connection URL. Takes priority over `DB_*`. Keep it private. |
| `DB_DRIVER` | `mysql` | `mysql` or `pgsql` when `DATABASE_URL` is not set. |
| `DB_HOST` | `127.0.0.1` | Database host. |
| `DB_PORT` | `3306` or `5432` | Database port. |
| `DB_NAME` | `medicine_inventory` | Database name. |
| `DB_USER` | `root` | Database user. |
| `DB_PASSWORD` | empty | Database password. |
| `DB_SSLMODE` | empty | Optional PostgreSQL SSL mode, such as `require`. |
| `ADMIN_USERNAME` | empty | Extra administrator login name. The built-in `doms212` always works. |
| `ADMIN_PASSWORD_HASH` | empty | Bcrypt hash for the extra environment administrator. Never store the plaintext password. |

Do not commit `.env`, database URLs or additional password hashes. The built-in demo credentials above are intentionally public; replace them before a real deployment.

## Local setup with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the project into `C:\xampp\htdocs\` (for example `Medicine-Inventory`), or use PHP's built-in server from the project root:

```bash
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

3. Create the database in phpMyAdmin or with MySQL:

```bash
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS medicine_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

4. Copy the environment template and edit it:

```bash
cp .env.example .env
```

Use these local values as a starting point:

```dotenv
APP_ENV=local
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=medicine_inventory
DB_USER=root
DB_PASSWORD=
# Optional extra administrator login; the built-in account still works.
ADMIN_USERNAME=
ADMIN_PASSWORD_HASH=
```

5. Create the schema, convert any old pending accounts and optionally add demo medicines:

```bash
C:\xampp\php\php.exe tools\db-init.php
C:\xampp\php\php.exe tools\db-init.php --seed
```

`--seed` only inserts demo rows when the medicines table is empty. Running the command again is safe.

6. Open the app:

- With XAMPP Apache: `http://localhost/Medicine-Inventory/public/`
- With the built-in server: `http://127.0.0.1:8000/`

7. Sign in with the administrator, or create a User account. Use **Accounts** to create Staff accounts.

Local credentials belong in `ACCOUNTS.local.md`, which is ignored by git and Docker. Do not put them in this README.

## Deploy on Render

1. Create a **PostgreSQL** instance in the same region as the web service.
2. Create a **Web Service** from the repository and choose the **Docker** environment.
3. Set the health check path to `/health.php`.
4. Add environment variables:

```text
APP_ENV=production
APP_TIMEZONE=Asia/Manila
DATABASE_URL=<Render Internal Database URL>
# Optional extra administrator login; the built-in account still works.
ADMIN_USERNAME=
ADMIN_PASSWORD_HASH=
```

5. Deploy. `docker/entrypoint.sh` listens on Render's `PORT`, runs `tools/db-init.php` to create missing tables and convert old pending accounts, then starts Apache.
6. Open the service, sign in as the administrator and verify the inventory.
7. Create Staff accounts from **Accounts**. Staff and Users can sign in immediately.
8. The built-in administrator needs no Render shell. To change its password, update `DEFAULT_ADMIN_PASSWORD_HASH` in the code or set `ADMIN_PASSWORD_HASH` in Render.

The container never writes demo data automatically. To seed a fresh demo database, run `php tools/db-init.php --seed` in the Render shell if available, or from a machine with `pdo_pgsql` and `DATABASE_URL` set to Render's external database URL.

## Tests

Lint every PHP file:

```bash
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
```

Run the HTTP smoke test against a running server and a test database:

```bash
php tests/smoke_test.php http://127.0.0.1:8000 <admin username> "<admin password>"
```

The test covers:

- health endpoint, sign-in redirect and CSRF protection;
- administrator login and logout;
- self-registration as User, immediate sign-in and read-only access;
- direct create/edit/delete requests from User and Guest sessions;
- administrator-created Staff accounts and Staff CRUD;
- account password reset and pending-account conversion;
- sidebar navigation, active states, quick actions, category chart and topbar breadcrumb;
- validation, pagination, search, category filters, low-stock and expiry filters, sorting and table/card views;
- medicine photo upload, replacement, removal, file cleanup and invalid-file rejection;
- stock in/out movements, history, quantity updates and overdraw rejection;
- XSS escaping and SQL injection attempts;
- PHP warnings/errors in responses.

Use a disposable test database. The test creates and removes its own medicines and test accounts.

## Security

- PDO prepared statements for all SQL.
- Whitelisted sort columns and directions.
- Escaped dynamic HTML output.
- Session CSRF tokens on every state-changing form, verified with `hash_equals`.
- Password hashing with `password_hash` and verification with `password_verify`.
- Login throttling in the session.
- POST-only logout and medicine deletion.
- Server-side role checks on every protected endpoint.
- Session cookies are `HttpOnly`, `SameSite=Lax`, secure over HTTPS and use strict mode.
- CSP, `X-Frame-Options`, `nosniff`, referrer policy and HSTS over HTTPS.
- Production error details are logged, not displayed.
- `.env` is ignored by git and the Docker build context.

## Troubleshooting

**Database connection failed**

- Confirm MySQL/PostgreSQL is running.
- Check `.env` or the Render environment variables.
- Confirm the database exists and the schema was created.
- Confirm `pdo_mysql` or `pdo_pgsql` is enabled.

**Built-in administrator sign-in fails**

Use username `doms212` and password `domspogi212`. The built-in login works even when `ADMIN_USERNAME` and `ADMIN_PASSWORD_HASH` are set; a malformed env admin only affects that extra login.

**A User sees no Add/Edit/Delete buttons**

That is expected. Users and Guests are read-only. Ask the administrator for a Staff account if changes are required.

**A Staff account cannot be created**

Only the administrator can create Staff accounts. Sign in as the administrator and open **Accounts**.

**Session expired**

Reload the page and submit again. Keep cookies enabled and use one consistent URL.

**Styles are missing**

Serve the `public/` directory as the document root. With XAMPP Apache, open `/Medicine-Inventory/public/`.

**Render health check fails**

- Confirm the service listens on Render's `PORT`.
- Check the logs for database connection errors.
- Confirm `DATABASE_URL` and both `ADMIN_*` variables are set on the web service.
- Open `/health.php`; a 503 means the database is unavailable.

## License

This project is provided for Medicine Inventory coursework and clinic use. Add a license before distributing it publicly.
