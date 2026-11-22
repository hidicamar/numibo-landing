---
name: numibo-landing-test-gate
description: Run this before you start any feature, bug fix or refactor in numibo-landing. Also run it before you run tests, migrations or anything that touches a database. It covers the liveness check, the only allowed way to run tests, and the known-broken list that no session must rediscover. It also covers the rules that stop a test run from destroying the dev database. Also use it when a test fails in setUp, a gate command refuses to start, or a suite aborts mid-run. Use it to decide whether work is BLOCKED or broken.
---

# numibo-landing test & environment gate

Every command below ran in this repo on **2026-11-22** at revision `9648a7a`, in the runtime
**Herd on macOS**. `<run>` is empty: bare `php` on the `PATH` is Herd's PHP 8.5.13. The commands
and errors are exact.

## 1. Liveness check, in this order

Every step finishes in seconds. No step is the test suite. The suite is in §2.

1. **The runtime is up.** `curl -sS -o /dev/null -w '%{http_code}' http://numibo-landing.test`
   prints `200`. Use `http`, not `https`. The Herd site is not secured, and
   `https://numibo-landing.test` fails with `Failed to connect to numibo-landing.test port 443`.
   When the site is down, Herd is not running. The user starts Herd. Never start a dev server
   through artisan.
2. **The smallest end-to-end check passes.** `php artisan test --compact
   --filter=PostCategoryPolicyTest` prints
   `{"tool":"pest","result":"passed","tests":2,"passed":2,"assertions":2,...}` in under 1 s.
   `"result":"passed"` is the signal. Do not use the full suite here.
3. **Tooling the agent relies on responds.** Laravel Boost 2 is installed. Its MCP tools were not
   called during setup. Without it, use `composer show --direct` and `php artisan` directly.
4. **Anything that needs network, VPN or credentials.** The production read path is **BLOCKED**,
   see §3.3. Network use inside the suite was not audited.

## 2. Running tests, the only allowed way

```
composer test                                                  # config:clear, then the suite; about 5 s
php artisan config:clear && php artisan test --compact        # the suite alone
php artisan test --compact --filter=<ClassOrTestName>          # one class, file or test
```

No cleanup is needed after a run. The other gates:

```
vendor/bin/pint --dirty --format agent     # formatter on changed files, under 1 s
npm run build                              # Vite, under 1 s
```

What a newcomer gets wrong:

- `composer test` runs only `config:clear` and `php artisan test`. It runs no Pint and no
  PHPStan. Run the formatter yourself.
- The output is agent JSON, not Pest's text. `"result":"passed"` is the pass signal.
- The suite is red today: 3 known failures, §3.1. Compare failing test names, not only counts.
- There is no static analysis. PHPStan is not installed. Do not add it without approval.
- `tests/Unit` is empty. All 13 test files are in `tests/Feature`.
- Never run a bare `vendor/bin/pint --format agent`. It rewrites the two files in §3.2.
- `phpunit.xml` sets `NUMIBOO_EARLY_ACCESS=false`, `MAIL_MAILER=array` and
  `QUEUE_CONNECTION=sync`.

### The cached-config danger

A cached `bootstrap/cache/config.php` overrides phpunit's `sqlite` `:memory:` connection.
`RefreshDatabase` then wipes the local MySQL database. `composer test` clears the config first.
Before a bare `php artisan test`, run `php artisan config:clear`. The plugin's guard hook denies a
test run while that file exists. `tests/TestCase.php` has the `setUpTraits()` guard. It fails every
test with `Tests are not using the in-memory SQLite database — refusing to run so the real database
is not wiped.` when the resolved connection is not `sqlite` `:memory:`. Keep that guard.

### Verification evidence

| Check | Command | Result on 2026-11-22 at `9648a7a` |
|---|---|---|
| Site | `curl -sS -o /dev/null -w '%{http_code}' http://numibo-landing.test` | `200` |
| Site, https | the same curl with `https://` | `000`, port 443 refused |
| Trivial test | `php artisan test --compact --filter=PostCategoryPolicyTest` | 2 passed, 2 assertions |
| Full gate | `composer test` | 108 tests, 105 passed, 3 failed, 689 assertions, 4.0 s, exit 1 |
| Formatter | `vendor/bin/pint --dirty --format agent` | `{"tool":"pint","result":"passed"}` on a clean tree |
| Formatter, full | `vendor/bin/pint --test` | fail, 2 files flagged, §3.2 |
| Types | none | PHPStan not installed, no `types:check` script |
| Frontend | `npm run build` | built in 438 ms, exit 0, one benign warning, §3.4 |
| Production | `querying-production` `select 1` | BLOCKED, §3.3 |
| Git hooks | `git config --get core.hooksPath` | unset; `.git/hooks` holds only samples |
| CI | `.github/workflows/` | absent |

Failing tests in the suite run:

- `LegalPagesTest` › `it renders the seeded legal content to guests`
- `MarketingPagesTest` › `it points the header CTAs at the app domain`
- `PricingPageTest` › `it renders the configured prices`

A Vite dev server was listening on `[::1]:5175` and `public/hot` existed during these runs.
Rendered pages in the test output referenced `http://[::1]:5175` font URLs.

### Destructive commands

The app's default connection is MySQL. `php artisan config:show database.default` prints `mysql`.
`phpunit.xml` overrides it to `sqlite` `:memory:`, and the `setUpTraits()` guard proves that at run
time. `bootstrap/cache/config.php` did not exist on 2026-11-22.

Never run against this checkout: `php artisan migrate:fresh`, `migrate:refresh`,
`migrate:rollback`, `db:wipe`, `db:seed`, `composer setup` (it runs `migrate --force`), or
`php artisan test` while a cached config exists. `php artisan sitemap:generate` reads the local
database and writes the gitignored `public/sitemap.xml`.

## 3. Known breakage, do not rediscover this

### 3.1 Three feature tests fail at `9648a7a`

`composer test` exits 1 with `"tests":108,"passed":105,"failed":3`. Each failure comes from
`TestResponseAssert.php` line 46. The rendered page HTML is elided below as `'<html…>'`.

- `LegalPagesTest` › `it renders the seeded legal content to guests`:
  `Failed asserting that '<html…>' [UTF-8](length: 65489) contains "Data controller" [ASCII](length: 15).`
- `MarketingPagesTest` › `it points the header CTAs at the app domain`:
  `Failed asserting that '<html…>' [UTF-8](length: 110518) contains "https://app.numibo.com/login" [ASCII](length: 28).`
- `PricingPageTest` › `it renders the configured prices`:
  `Failed asserting that '<html…>' [UTF-8](length: 87844) contains "3.99" [ASCII](length: 4).`

Each rendered page has `<html lang="sl">`. The cause was not investigated during setup. No fix
exists in the repo.

### 3.2 Pint flags two committed files

`vendor/bin/pint --test` prints `{"tool":"pint","result":"fail",...}` for:

- `bootstrap/providers.php`: `fully_qualified_strict_types`, `single_line_after_imports`
- `config/laravellocalization.php`: `single_line_comment_spacing`, `binary_operator_spaces`

`vendor/bin/pint --dirty --format agent` passes, so day-to-day formatting is unaffected. Fixing
these two files is the user's decision.

### 3.3 Production read path is BLOCKED

`php <flow>/skills/querying-production/scripts/query.php --purpose "..." --sql "select 1"` exits 2
with:

```
BLOCKED: PROD_DB_DATABASE is missing or empty in .env
```

`PROD_DB_DATABASE` and `PROD_DB_PASSWORD` are present in `.env` but empty. `PROD_DB_SSH_HOST` and
`PROD_DB_USERNAME` are set. The user fills the empty keys. No agent edits `.env` to get past this.

### 3.4 Vite build warning, benign

`npm run build` prints `[plugin laravel:fonts] Optimized font fallbacks require the optional
"fontaine" package. Install it, or set "optimizedFallbacks: false" on your fonts to disable the
feature.` The build still succeeds. Do not add the dependency to silence it.

## 4. The durable fix, not done

1. Find why the three tests in §3.1 fail, then fix the code or the tests with the user's approval.
2. The user fills `PROD_DB_DATABASE` and `PROD_DB_PASSWORD` in `.env`, then reruns the `select 1`
   gate.
3. Decide whether to run Pint on the two files in §3.2.

## 5. Verifying a change when tests cannot

In descending order of evidence:

1. **A Pest feature test** through the route or `Livewire::test(...)`, run with the §2 command.
   Mail uses the `array` mailer and the queue is `sync` in tests.
2. **A command run:** `php artisan sitemap:generate` writes `public/sitemap.xml`. Check that it
   lists the localized public pages and published posts. `GenerateSitemapTest` covers it.
3. **A read-only query** through Boost `database-query` against the local MySQL database, with the
   statement and the row count in the report.
4. **A `[manual]` recipe** on `http://numibo-landing.test`. Each public page below printed `200`
   on 2026-11-22:
   - `/` home, `/cenik` pricing, `/blog` and `/blog/{slug}` posts.
   - `/politika-zasebnosti`, `/pogoji-uporabe`, `/piskotki`: legal pages rendered from seeded
     content.
   - `/up`: the health check.
   - `/admin` redirects with `302` to `/admin/login`. Filament resources live at `/admin/posts`,
     `/admin/post-categories`, `/admin/pages`, `/admin/faqs` and `/admin/profile`.
   - Slugs are translated by mcamara/laravel-localization. The default locale renders
     `<html lang="sl">`.
   - Email: `php artisan config:show mail.default` prints `log`. The `log` mailer writes mail to the
     application log, not to an inbox.
   - Queue: `php artisan config:show queue.default` prints `database`. No tasks are scheduled.

"It should work" is not evidence. Say what was not verified and why.
