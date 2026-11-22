# Project profile — numibo-landing

Only what differs from the `flow` defaults. Every command here ran in this checkout on 2026-11-22.

## Overrides

- **Run project commands in:** host via Herd. Bare `php` on the `PATH` is Herd's PHP 8.5.13. For
  npm: host.
- **Site URL:** `http://numibo-landing.test`. The Herd site is not secured. `https://` fails with
  `Failed to connect to numibo-landing.test port 443`, so a `000` from an https curl means the wrong
  scheme, not a down site.
- **Tests:** `composer test`. The script runs `php artisan config:clear` and then `php artisan test`.
  It runs no lint and no static analysis.
- **Mandatory cleanup after tests:** none
- **Migration round trip:** none. `tests/Pest.php` applies `RefreshDatabase` to `tests/Feature` on
  in-memory SQLite. Never run a rollback against the local MySQL database.
- **NEVER run here:** `php artisan migrate:fresh`, `migrate:refresh`, `migrate:rollback`,
  `db:wipe`, `db:seed`, `composer setup` (it runs `migrate --force`), and `php artisan test` while
  `bootstrap/cache/config.php` exists. All of these hit the local MySQL database.
- **Formatter:** `vendor/bin/pint --dirty --format agent`. There is no `lint` or `lint:check`
  composer script. A full `vendor/bin/pint --test` flags two committed files, see Known breakage.
- **Static analysis:** none. PHPStan and Larastan are not installed. `composer.json` has no
  `types:check` script.
- **Extra stack:** Laravel 13.43.0, Pest 4, Livewire 4 with Flux Pro 2, Filament 5 admin panel at
  `/admin` with the Spatie media library plugin. Also mcamara/laravel-localization with translated
  route slugs, spatie/laravel-medialibrary 11, spatie/laravel-sitemap 8, spatie/laravel-sluggable 4,
  cknow/laravel-money 8 and the Brevo PHP SDK 5. `auth.json` is gitignored and holds the Flux Pro
  credentials.
- **Spec / docs location in the repo:** `PRODUCT.md` and `PRD-landing-migration.md` in the repo
  root are tracked. Their content was not read during setup.

## Skills

- **Environment gate skill:** `numibo-landing-test-gate`. Liveness: `curl -sS -o /dev/null -w
  '%{http_code}' http://numibo-landing.test` prints `200`, then `php artisan test --compact
  --filter=PostCategoryPolicyTest` prints `"result":"passed","tests":2`.
- **Domain skills:** fluxui-development, impeccable, infer-conventions, laravel-best-practices,
  livewire-development, tailwindcss-development, testing-best-practices. `.claude/agents/` holds
  four `impeccable-*` agents.

## Databases

- Local: MySQL `<DB_DATABASE>` via Herd. `php artisan config:show database.default` prints
  `mysql`.
- **Production targets** (read only through `querying-production`, never written to): one target,
  `PROD_DB_*`. **BLOCKED** on 2026-11-22. The runner exited 2 with:

  ```
  BLOCKED: PROD_DB_DATABASE is missing or empty in .env
  ```

  `PROD_DB_DATABASE` and `PROD_DB_PASSWORD` are present in `.env` but empty. The user fills them.
  No agent edits `.env` to get past it.

## Known breakage

Details and exact strings live in `.claude/skills/numibo-landing-test-gate/SKILL.md` §3.

- The suite is red at `9648a7a`: 108 tests, 105 passed, 3 failed. The failures are in
  `LegalPagesTest`, `MarketingPagesTest` and `PricingPageTest`.
- `vendor/bin/pint --test` fails on `bootstrap/providers.php` and `config/laravellocalization.php`.
  `pint --dirty` is clean.
- Production read path BLOCKED, see Databases above.
- `npm run build` prints a `fontaine` warning. The build succeeds.
