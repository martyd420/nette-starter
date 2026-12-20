![User administration](doc/screenshots/screenshot_1.png)

A web application skeleton built with **[Nette Framework](https://github.com/nette/nette)**, **[Nettrine](https://github.com/nettrine)** (Doctrine ORM for Nette), and **[Vite](https://github.com/vitejs/vite)**, featuring ready-to-use **user login/registration**, **translations** via **[contributte/translation](https://github.com/contributte/translation)** and **[contributte/datagrid](https://github.com/contributte/datagrid)**.
This project comes pre-configured with **[Bootstrap 5](https://github.com/twbs/bootstrap)** and **[Tabler](https://github.com/tabler/tabler)** for a responsive administration UI.


&nbsp;&nbsp;[![PHPStan & CS](https://github.com/martyd420/nette-starter/actions/workflows/phpstan.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/phpstan.yml)
&nbsp;&nbsp;[![NPM Build](https://github.com/martyd420/nette-starter/actions/workflows/NPM%20Build.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/NPM%20Build.yml)
&nbsp;&nbsp;[![Nette Tester](https://github.com/martyd420/nette-starter/actions/workflows/Nette%20Tester.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/Nette%20Tester.yml)
&nbsp;&nbsp;[![Installation](https://github.com/martyd420/nette-starter/actions/workflows/Installation.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/Installation.yml)

## Features

- **Stack**: [Nette 3.2](https://github.com/nette/nette), PHP 8.3+, [Vite](https://github.com/vitejs/vite) (HMR + auto reload for Latte templates).
- **ORM**: [Doctrine ORM 3](https://github.com/doctrine/orm) via [Nettrine](https://github.com/nettrine).
- **Auth**: User registration, login with a limit on failed attempts, password reset by e-mail, roles, and user management.
- **Admin UI**: [Tabler Admin Dashboard](https://github.com/tabler/tabler) (Bootstrap 5) with a responsive layout.
- **DataGrid**: Powerful datagrid via [ublaboo/datagrid](https://github.com/ublaboo/datagrid) and [@contributte/datagrid](https://github.com/contributte/datagrid).
- **AJAX**: AJAX support via [Naja](https://naja.js.org/).
- **Translations**: Multi-language support using [contributte/translation](https://github.com/contributte/translation).
- **Assets**: Nette assets support with [Vite](https://github.com/vitejs/vite).
- **Tools**: PHP-CS-Fixer for code style, PHPStan for static analysis, Nette Tester for testing, and Tracy for debugging.
- **CLI**: Console support via [contributte/console](https://github.com/contributte/console).
- **Icons**: [Bootstrap Icons](https://icons.getbootstrap.com/), bundled; no assets are loaded from third-party servers.
- **Forms**: Custom `BootstrapRenderer` and `BootstrapHorizontalRenderer` for easy Bootstrap 5 form rendering in administration.

## Project Structure

- `private/app`: PHP application logic (Presenters, Models, Services).
  - `Model`: Doctrine entities, repositories, facades, and services.
  - `Presentation`: Latte templates and Nette presenters.
  - `lang`: Translation files (NEON).
- `private/config`: Configuration files (NEON).
- `private/migrations`: Doctrine migrations.
- `private/assets`: Frontend source files (JS, CSS).
- `web`: Public directory (entry point, compiled assets).
- `tests`: Unit and integration tests.

## Prerequisites

- **PHP** >= 8.3 with the `pdo_mysql`, `intl` and `mbstring` extensions
- **Node.js** >= 20.19 (v24 recommended)
- **MySQL** or **MariaDB** database

## Installation

1. **Install via Composer**
   ```bash
   composer create-project martyd420/nette-starter my-project
   cd my-project
   ```

2. **Install Frontend dependencies**
   ```bash
   nvm use 24
   npm install
   ```

3. **Create a database**

   Skip this if you already have one. In the MariaDB or MySQL console:
   ```sql
   CREATE DATABASE nsdb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'nettestarter'@'localhost' IDENTIFIED BY 'nettestarter123';
   GRANT ALL ON nsdb.* TO 'nettestarter'@'localhost';
   ```

4. **Configure the application**

   Database and mailer credentials live in `private/config/local.neon`, which is
   not committed. Create it from the example and adjust it:
   ```bash
   cp private/config/local.neon.example private/config/local.neon
   ```

5. **Initialize the database**

   This drops **every table** in the configured database, runs the migrations and
   loads development data including an administrator:
   ```bash
   composer db:reset
   ```

6. **Build the assets and start the server**
   ```bash
   npm run build
   php -S localhost:8000 -t web
   ```

   Open http://localhost:8000 and sign in with the
   [default credentials](#default-credentials).

## Docker

The repository ships with a Docker setup (Apache + mod_php, MariaDB, Mailpit and a
Vite dev server) so you can run the whole stack without installing PHP, Node or a
database on the host. Only Docker and the Compose plugin are required.

### Development

1. **Point the app at the containers.** Create `private/config/local.neon` from
   the Docker example:
   ```bash
   cp private/config/local.docker.neon.example private/config/local.neon
   ```

2. **Start the stack:**
   ```bash
   docker compose up --build
   ```
   On first start the `app` container installs the Composer dependencies
   automatically. Services are published on `127.0.0.1` only, because the
   application runs in debug mode (`APP_DEBUG=1`):

   | Service | URL / port | Notes |
   | --- | --- | --- |
   | Application (Apache) | http://localhost:8080 | document root `web/` |
   | Vite dev server (HMR) | http://localhost:5173 | started by the `node` service |
   | Mailpit (caught mail) | http://localhost:8025 | SMTP on `1025` |
   | Adminer | http://localhost:8081 | database administration |
   | MariaDB | `localhost:3307` | db `nsdb`, user `nettestarter` |

3. **Initialize the database** (schema + fixtures) once the containers are up:
   ```bash
   docker compose exec -u www-data app composer db:reset
   ```

4. **Console / Composer commands** run inside the `app` container. Run anything
   that writes to `private/temp` or `private/log` as `www-data` (the entrypoint
   maps that user to your host UID, so generated files stay writable on both
   sides):
   ```bash
   docker compose exec -u www-data app php private/cli/console.php migrations:migrate
   docker compose exec -u www-data app composer phpstan
   ```

To enable Xdebug for a run, export `XDEBUG_MODE` (it listens on port `9003`):
```bash
XDEBUG_MODE=debug docker compose up
```

### Production image

A self-contained production image (baked code, `composer install --no-dev`,
pre-built assets, tuned opcache) is built via the override file. Compared to
development it does not publish the database port, does not start Adminer, Mailpit or
the Vite server, turns debug mode off, and requires real database passwords:

1. Create `private/config/local.neon` with the production database (host `db`,
   user `nettestarter`, password = `DB_PASSWORD` below), a real SMTP server and
   `appUrl`, the public URL used for links in e-mails.
   It is not baked into the image; the container mounts it read-only.
2. Set the database passwords, either exported in the shell or in an untracked
   `.env` file next to `docker-compose.yml`:
   ```bash
   DB_ROOT_PASSWORD=change-me-root
   DB_PASSWORD=change-me
   ```
   MariaDB applies them only when it initialises an empty data volume.
3. Build and start:
   ```bash
   docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
   ```
   The application listens on port 8080, or on `APP_PORT` if you set it.
4. Create the schema and the first administrator (asks for a password):
   ```bash
   docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -u www-data app \
     php private/cli/console.php migrations:migrate --no-interaction
   docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -u www-data app \
     php private/cli/console.php app:create-admin you@example.com
   ```

## Deployment without Docker

1. Point the document root to `web/` and make `private/temp` and `private/log`
   writable for the web server. Nothing else from the project may be public.
2. Create `private/config/local.neon` with the database, the mailer and `appUrl`.
3. Install, build and migrate:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php private/cli/console.php migrations:migrate --no-interaction
   php private/cli/console.php app:create-admin you@example.com
   ```
4. Delete `private/temp/cache` after every deployment and every change of the
   configuration. Outside debug mode the cache is never refreshed automatically.

Debug mode turns on for requests from `127.0.0.1`. If a reverse proxy on the same
machine does not send `X-Forwarded-For`, set `APP_DEBUG=0` for PHP, otherwise
visitors would see Tracy. Also list the proxy in `local.neon`, so that the
application knows the real client address, which the login limit depends on:
```neon
http:
	proxy: 127.0.0.1
```

## Development

### 1. Start Frontend Server (Vite)
This will start the Vite development server (usually on port 5173) with Hot Module Replacement (HMR).
```bash
npm run dev
```

### 2. Start Backend Server
You can use the built-in PHP server or your preferred web server (Apache/Nginx/Docker).
To use the built-in PHP server:
```bash
php -S localhost:8000 -t web
```

Access the application at: `http://localhost:8000`

### 3. Database Management
For further database changes during development, you can use Doctrine migrations or schema-tool via console:
```bash
# Generate a migration from the changes in entities
php private/cli/console.php migrations:diff

# Apply migrations
php private/cli/console.php migrations:migrate
```

The console runs without debug mode, so it does not notice new services or
a changed configuration. Run it with `APP_DEBUG=1`, or delete `private/temp/cache`.

### Tests

`composer tester` runs unit tests. Integration tests need a database of their own,
which they **wipe**; its name has to contain `test`. Without these variables they
are skipped:
```bash
export TEST_DB_HOST=127.0.0.1 TEST_DB_PORT=3306 TEST_DB_NAME=starter_test
export TEST_DB_USER=starter TEST_DB_PASSWORD=starter
composer tester
```

`tests/smoke.sh <url> <admin e-mail> <password>` checks a running instance over HTTP.

## Default Credentials

The `composer db:reset` command creates a default administrator with the `superadmin` role - **development only credentials**:

- **Email:** `admin@example.com`
- **Password:** `123456`

## Available Commands

### Composer Scripts
Defined in `composer.json`:

- `composer db:reset`: **Destructive!** Clears the cache, drops every table in the configured database, runs migrations, and loads fixtures.
- `composer cs:check`: Checks code style with PHP-CS-Fixer (dry-run).
- `composer cs:fix`: Automatically fixes code style with PHP-CS-Fixer.
- `composer phpstan`: Runs static analysis on `private/app`.
- `composer tester`: Runs unit and integration tests.
- `php private/cli/console.php app:create-admin <email>`: Creates an administrator.
- `php private/cli/console.php`: Access to various Doctrine and system commands.

### NPM Scripts
Defined in `package.json`:

- `npm run dev`: Starts the Vite development server.
- `npm run build`: Builds frontend assets for production (`web/assets/`).

### Screenshots

![Registration](doc/screenshots/screenshot_2.png)

![User Edit](doc/screenshots/screenshot_3.png)

![Form examples in dark mode](doc/screenshots/screenshot_4.png)

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Report vulnerabilities as described in
[SECURITY.md](SECURITY.md). Changes are listed in [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](LICENSE)
