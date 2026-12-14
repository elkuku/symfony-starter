# CLAUDE.md

@AGENTS.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This Is

An opinionated Symfony 8.x project template for user management with social OAuth login (Google, GitHub, GitLab). In `dev` it uses a form-based login; in `prod` it uses social login only.

## Commands

### Setup
```bash
bin/install   # Full setup: Docker, migrations, fixtures
bin/start     # Start dev environment (Docker + Symfony server)
bin/stop      # Stop Docker containers
```

`bin/install`, `bin/start`, `bin/stop` and `bin/deploy` are stubs installed by the `elkuku/symfony-utils` Flex recipe (custom endpoint `elkuku/recipes`, configured in `composer.json`); they run the scripts in `vendor/elkuku/symfony-utils/resources/scripts/`, which `composer update` keeps current. Change them in `elkuku/symfony-utils`, not here. `bin/deploy` runs on the server; `PHP_BIN`/`COMPOSER_BIN` override the PHP and Composer binaries.

### Testing & Quality (run via `symfony php` / `symfony console` to pick up correct PHP)
```bash
make tests                              # Full test suite: PHPUnit + PHPStan + Rector (dry-run) + PHP-CS-Fixer
vendor/bin/phpunit --testdox tests/Path/To/SomeTest.php  # Single test file
vendor/bin/phpstan --memory-limit=256M  # Static analysis (level 8+)
vendor/bin/rector process --dry-run     # Check modernization suggestions
vendor/bin/php-cs-fixer check --diff    # Check code style
vendor/bin/php-cs-fixer fix             # Auto-fix code style
```

`make tests` drops and recreates the test database before running PHPUnit (uses `APP_ENV=test`). Run it after every code change; running PHPUnit alone against a reused test database gives false failures.

### Maintenance
```bash
composer check       # Check outdated assets, PHP deps, and recipes
composer db-diagram  # Update the Mermaid DB diagram in readme.md (elkuku/doctrine-mermaid-bundle)
composer screenshot  # Retake assets/docs/screenshot.png (bin/screenshot.mjs, needs Node.js + Chrome)
symfony console user-admin  # Interactive user management CLI
bin/maintenance on [IP|CIDR ...]|off|status  # Maintenance page (503), optional IP allowlist
```

`bin/deploy`, `bin/maintenance`, `bin/maintenance.php` and the other recipe scripts in `bin/` come from `elkuku/symfony-utils`; change them there, not here. `public/index.php` requires `bin/maintenance.php` before the autoloader; `templates/maintenance.html` is the static page it serves (no external assets).

## Known Pitfalls

- PHPStan: fix the reported error. Never add entries to the baseline or `@phpstan-ignore` comments to make it pass.
- Migrations: after `doctrine:migrations:diff`, remove the "Auto-generated Migration" docblock, fill in `getDescription()`, and check that the migration contains only the schema changes of the current task.

## Architecture

### Entities & Enums
- **`User`** (`user` table, always quoted in raw SQL because `USER` is reserved in PostgreSQL) — single entity, implements `UserInterface`. Uses `identifier` (unique string) as the username. OAuth IDs (`googleId`, `gitHubId`, `gitLabId`) are nullable. Role is stored via `UserRole` enum.
- **`UserRole`** enum — `ROLE_USER` (default) and `ROLE_ADMIN`.

### Controllers
Single-action controller pattern under `src/Controller/`:
- `User/` — CRUD (Index, Create, Read, Update, Delete), each in its own class
- `Security/` — OAuth start/check routes (Google, GitHub, GitLab) plus `LoginFormController`. Logout has no controller: the firewall handles the `app_logout` route.
- `System/` — `AboutController`, `LogviewController`
- `ProfileController`, `DefaultController`

Access control uses `#[IsGranted()]` attributes.

### Security
Multi-authenticator: form login + OAuth2 via `knpuniversity/oauth2-client-bundle`. Remember-me is enabled. The password-less `LoginFormAuthenticator` is added to the firewall only under `when@dev`/`when@test` in `security.yaml`. The firewall's `entry_point_path: app_login` redirects anonymous users to the login page in every environment. Logout is POST-only (`app_logout` in `config/routes/security.yaml`); the nav bar posts it with Twig's `logout_button()`, which adds the double-submit CSRF attributes to the token field. `Security/Voter/UserVoter` (`USER_DELETE`, `USER_CHANGE_ROLE`) stops admins from deleting their own account or changing their own role.

There are intentionally two Google logins (`GoogleAuthenticator` = OAuth redirect, `GoogleIdentityAuthenticator` = Sign in with Google). Projects built from the template remove one; see `doc/google-login.md`. Don't remove either in the template itself.

### Frontend
Asset Mapper (no Webpack), Bootstrap, Stimulus, Twig Components, UX Icons.

### Database
PostgreSQL via Docker Compose. Doctrine ORM with migrations. Fixtures in `src/DataFixtures/` create one regular user and one admin.

### Custom Bundle
`ElkukuSymfonyUtilsBundle` (elkuku/symfony-utils) — provides `/system/info/`, the About and deploy log pages, `git_commit()` for templates and a Git panel in the profiler; configured in `config/packages/elkuku_symfony_utils.yaml`.

## Environment Variables
OAuth credentials go in `.env.local` (gitignored):
- `OAUTH_GOOGLE_ID` (both Google logins), `OAUTH_GOOGLE_SECRET` (OAuth redirect login only)
- `OAUTH_GITHUB_CLIENT_ID`, `OAUTH_GITHUB_CLIENT_SECRET`
- `OAUTH_GITLAB_CLIENT_ID`, `OAUTH_GITLAB_CLIENT_SECRET`

The `GOOGLE_*` variables (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_API_KEY`, `GOOGLE_AUTH_CONFIG`) come from the `google/apiclient` recipe and configure the `Google\Client` service in `config/packages/google_apiclient.yaml`. Sign-in doesn't use them: `GoogleIdentityAuthenticator` builds its own client from `OAUTH_GOOGLE_ID`. Leave them empty unless you call Google APIs.
