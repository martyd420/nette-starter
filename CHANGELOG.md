# Changelog

The starter is copied into your project, so upgrading means porting the changes
you need. Security fixes are marked.

## 0.3.1 - 2026-12-29

### Fixed

- **Security:** `nette/php-generator` and `nette/utils` updated because of advisories.
- **Security:** Adminer up to 6.3.3 lets anyone who can open its login page run code
  on the server. If you use the Docker stack, get the fixed image with
  `docker compose pull adminer && docker compose up -d adminer`.

### Changed

- `contributte/event-dispatcher` updated to 0.10. If you set its `debug` option, it
  is now a structure (`panel`, `deep`) instead of a boolean.

## 0.3.0 - 2026-12-20

### Fixed

- **Security:** a ban, a role change or a password change now applies to users who
  are already signed in. Roles used to stay in the session for up to 30 days.
- **Security:** the bundled Adminer 5.4.1, which has known vulnerabilities, is gone
  from the public document root. The Docker stack runs it as a separate container.
- **Security:** admin flash messages are no longer printed into inline JavaScript.
- **Security:** `nette/http` and `nette/php-generator` updated because of advisories.
- `composer create-project` works out of the box; the `log` directory was missing.
- The Docker development stack runs in debug mode, so Tracy and Vite HMR work.
- `composer db:reset` clears the cache first, so it cannot drop the schema of
  a previously configured database.
- Logging no longer saves unfinished entity changes and survives a rollback.
- The `superadmin` role can enter the administration, accounts that are not active
  cannot sign in.
- A duplicate e-mail in the administration and an unknown `lang` no longer end
  with error 500.
- The user grid loads profiles with a single query.

### Added

- Initial migration and the `app:create-admin` command for production.
- Password reset by e-mail, a limit on failed login attempts, and a minimum
  password length of 8 characters.
- `APP_DEBUG` environment variable, `appUrl` and `database.port` parameters.
- Integration tests against a real database and an HTTP smoke test, both in CI.
- `LICENSE` file.

### Changed

- Only a superadmin can manage superadmin accounts, and nobody can change their
  own role or status.
- `composer db:reset` creates the schema with migrations and drops every table in
  the configured database, not only the mapped ones.
- The development administrator is `admin@example.com`.
- Docker development ports are published on `127.0.0.1` only.
- The project is licensed under MIT only.

### Removed

- `UserGroup`, company data in `UserProfile` and the address in the registration form.
