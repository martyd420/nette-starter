![Dashboard](doc/screenshots/screenshot_1.png)

A web application skeleton built with **[Nette Framework](https://github.com/nette/nette)**, **[Nettrine](https://github.com/nettrine)** (Doctrine ORM for Nette), and **[Vite](https://github.com/vitejs/vite)**, featuring ready-to-use **user login/registration**, **translations** via **[contributte/translation](https://github.com/contributte/translation)** and **[contributte/datagrid](https://github.com/contributte/datagrid)**.
This project comes pre-configured with **[Bootstrap 5](https://github.com/twbs/bootstrap)** and **[Tabler](https://github.com/tabler/tabler)** for a responsive administration UI.


&nbsp;&nbsp;[![PHPStan & CS](https://github.com/martyd420/nette-starter/actions/workflows/phpstan.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/phpstan.yml)
&nbsp;&nbsp;[![NPM Build](https://github.com/martyd420/nette-starter/actions/workflows/NPM%20Build.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/NPM%20Build.yml)
&nbsp;&nbsp;[![Nette Tester](https://github.com/martyd420/nette-starter/actions/workflows/Nette%20Tester.yml/badge.svg)](https://github.com/martyd420/nette-starter/actions/workflows/Nette%20Tester.yml)
## Features

- **Stack**: [Nette 3.2](https://github.com/nette/nette), PHP 8.3+, [Vite](https://github.com/vitejs/vite) (HMR + auto reload for Latte templates).
- **ORM**: [Doctrine ORM 3](https://github.com/doctrine/orm) via [Nettrine](https://github.com/nettrine).
- **Auth**: Pre-configured user registration, login, and basic management example
- **Admin UI**: [Tabler Admin Dashboard](https://github.com/tabler/tabler) (Bootstrap 5) with a responsive layout.
- **DataGrid**: Powerful datagrid via [ublaboo/datagrid](https://github.com/ublaboo/datagrid) and [@contributte/datagrid](https://github.com/contributte/datagrid).
- **AJAX**: AJAX support via [Naja](https://naja.js.org/).
- **Translations**: Multi-language support using [contributte/translation](https://github.com/contributte/translation).
- **Assets**: Nette assets support with [Vite](https://github.com/vitejs/vite).
- **Tools**: PHP-CS-Fixer for code style, PHPStan for static analysis, Nette Tester for testing, and Tracy for debugging.
- **CLI**: Console support via [contributte/console](https://github.com/contributte/console).
- **Icons**: [Bootstrap Icons](https://icons.getbootstrap.com/) (CDN).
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

- **PHP** >= 8.3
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

3. **Database Configuration**
 
   Database and mailer credentials live in `private/config/local.neon`, which is
   not committed. Create it from the example and fill in your local database
   (e.g. `nsdb`, user `nettestarter`):
   ```bash
   cp private/config/local.neon.example private/config/local.neon
   ```


4. **Initialize Database**
 
   Run the following command to create the schema and load default fixtures (admin user):
   ```bash
   composer db:reset
   ```

5. **Build Assets**
   For production build:
   ```bash
   npm run build
   ```

## Docker

The repository ships with a Docker setup (Apache + mod_php, MariaDB, Mailpit and a
Vite dev server) so you can run the whole stack without installing PHP, Node or a
database on the host. Only Docker and the Compose plugin are required.

### Development

1. **Point the app at the containers.** Create `private/config/local.neon` from
   `private/config/local.neon.example` and use the Docker variant at the end of
   that file (`database.host: db`, password `nettestarter123`, mail routed to
   Mailpit):
   ```bash
   cp private/config/local.neon.example private/config/local.neon
   ```

2. **Start the stack:**
   ```bash
   docker compose up --build
   ```
   On first start the `app` container installs the Composer dependencies
   automatically. Services exposed on the host:

   | Service | URL / port | Notes |
   | --- | --- | --- |
   | Application (Apache) | http://localhost:8080 | document root `web/` |
   | Vite dev server (HMR) | http://localhost:5173 | started by the `node` service |
   | Mailpit (caught mail) | http://localhost:8025 | SMTP on `1025` |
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
development it does not publish the database port, does not start Mailpit or the
Vite server, and requires real database passwords:

1. Create `private/config/local.neon` with the production database (host `db`,
   user `nettestarter`, password = `DB_PASSWORD` below) and a real SMTP server.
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
# Generate migration
php private/cli/console.php migrations:diff

# Apply migrations
php private/cli/console.php migrations:migrate
```

## Default Credentials

The `composer db:reset` command creates a default administrator account - **development only credentials**:

- **Email:** `starter@pcdr.cz`
- **Password:** `123456`

## Available Commands

### Composer Scripts
Defined in `composer.json`:

- `composer db:reset`: **Destructive!** Drops the database schema, clears cache, creates new schema, and loads fixtures.
- `composer cs:check`: Checks code style with PHP-CS-Fixer (dry-run).
- `composer cs:fix`: Automatically fixes code style with PHP-CS-Fixer.
- `composer phpstan`: Runs static analysis on `private/app`.
- `composer tester`: Runs unit/integration tests.
- `php private/cli/console.php`: Access to various Doctrine and system commands.

### NPM Scripts
Defined in `package.json`:

- `npm run dev`: Starts the Vite development server.
- `npm run build`: Builds frontend assets for production (`web/assets/`).

### Screenshots

![Registration](doc/screenshots/screenshot_2.png)

![User Edit](doc/screenshots/screenshot_3.png)

![User Edit](doc/screenshots/screenshot_4.png)