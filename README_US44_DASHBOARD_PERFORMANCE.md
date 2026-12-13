# US-44 — Dashboard Performance Verification

**Purpose:** measure the actual response latency of (1) Risk Dashboard and (2) dynamic Risk Matrix drill-down, using exactly 1,000 synthetic Risk Findings, 5 separate authenticated accounts, and at least 100 HTTP requests for **each** interface. The pass condition is **at least 95% of requests returned HTTP 200 within 2.0 seconds** for each interface, with zero HTTP errors.

**Important:** This package is a *benchmark harness*, not a passing performance result. It has not been executed against your Windows server. Do not mark US-44 complete until you obtain and review actual run results.

## Files

- `app/Console/Commands/SeedUs44Performance.php`: safe, self-checking Artisan command; inserts **200 stories × 5 findings = 1,000** into an **empty, isolated MySQL database whose name ends in `_perf`**; also creates 5 benchmark accounts with permission `dashboard.risks.view`.
- `performance/us44_benchmark.py`: Python 3 standard-library HTTP test; logs in five *separate sessions*; runs 100 requests per endpoint with five workers; outputs granular CSV and structured JSON, including p95 and percent within the 2-second threshold.

The patch does **not** modify the Dashboard Controller, views, routes, or existing migrations.

## 1. Prepare isolated database (do not use actual project DB)

Create a NEW empty MySQL database, using the same MySQL instance as the app if desired. Example, through a SQL admin tool:

```sql
CREATE DATABASE user_story_risk_tool_perf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Copy `.env` to `.env.performance` (never commit either file). Edit `.env.performance`:

```ini
APP_ENV=performance
APP_DEBUG=false
APP_URL=http://127.0.0.1:8001
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=user_story_risk_tool_perf
# DB_USERNAME and DB_PASSWORD: your local test DB credentials
SESSION_DRIVER=file
CACHE_STORE=file
```

**Check database and config first**. Ensure `php artisan config:clear` has been run, then:

```powershell
php artisan --env=performance migrate:status
```

This should show migrations as Pending in the new performance database. If the application reports your existing project database, **STOP**. Never use `migrate:fresh` / `db:wipe` on the real project database.

```powershell
php artisan --env=performance migrate
```

The new performance database must contain no existing project data. The seed command refuses a database name that does not end in `_perf` or one with any records in key tables. It will not delete data.

## 2. Seed exactly 1,000 synthetic findings

Choose a **temporary benchmark-only password** with at least 12 characters. Password passed on the command line may be visible in shell history; use an isolated local test environment and do not reuse a real password.

```powershell
php artisan --env=performance us44:seed --password="BenchmarkOnly_12345!"
```

You should see a successful confirmation for `1000 Risk Findings, 200 User Stories and five readers`.

Verify count explicitly:

```powershell
php artisan --env=performance tinker --execute="dump(config('database.connections.mysql.database'), DB::table('risk_findings')->count());"
```

Expected: `user_story_risk_tool_perf` and `1000`.

## 3. Start isolated HTTP server

In a separate PowerShell window from the same project folder:

```powershell
php artisan --env=performance serve --host=127.0.0.1 --port=8001
```

**Interpretation:** The PHP development server on Windows may handle requests serially or with limited concurrency. It is sufficient for a **local preliminary smoke benchmark**, but not a defensible multi-worker production-like performance result. For formal acceptance testing, run the same benchmark against a localhost-accessible Apache/Nginx + multiple PHP workers configuration and record server/hardware conditions.

## 4. Run 5 concurrent users × 100 requests per interface

In another PowerShell window:

```powershell
python performance/us44_benchmark.py --base-url http://127.0.0.1:8001 --password "BenchmarkOnly_12345!" --requests-per-interface 100 --workers 5
```

Per endpoint, the script uses five separately authenticated reader sessions and distributes 100 requests across five concurrent threads, 20 each. Login and preflight are **excluded** from measured request latencies. Both `/risk-dashboard` and `/risk-dashboard?matrix_probability=3&matrix_impact=3` are tested. Unauthenticated redirects and HTTP errors are failures.

Outputs (local, do **not** commit real credentials or dataset):

- `performance/us44_results.csv` — 200 individual timings / status / errors.
- `performance/us44_results.json` — summary and per-interface pass/fail.

A process exit code of 0 means both measured interfaces met the threshold **on that run**; any other code signals an error or unmet criterion.

**Caution:** A successful fast test run is not proof of high performance in every environment. Report measured deployment, PHP version, database, server worker count, machine specifications, date/time, sample size, median, p95, errors, and pass percentages.

## 5. Documentation acceptance checklist

- [ ] Isolated database name ends with `_perf` and has exactly 1,000 Risk Findings.
- [ ] Five separate users successfully authenticate with `dashboard.risks.view`.
- [ ] Dashboard: >=100 requests measured, >=95% are HTTP 200 and <=2 seconds.
- [ ] Dynamic Risk Matrix drill-down: >=100 requests measured, >=95% are HTTP 200 and <=2 seconds.
- [ ] Logs show zero HTTP errors, redirects or timeouts.
- [ ] Results include benchmark hardware, web server model/worker count, DB backend, date/time, raw CSV and JSON report.
- [ ] Manual review confirms Dashboard/Matrix counts and UAT.

If either latency objective fails, **do not label US-44 done**. Inspect server worker constraints, database queries and query indexes; then optimize with regression tests and repeat the measurement.
