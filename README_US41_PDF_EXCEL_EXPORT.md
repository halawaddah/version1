# US-41 — Risk Assessment Report PDF + Excel (XLSX) Export

## What this patch does

- Adds `GET /risk-reports/export/pdf` (`risk-reports.export.pdf`) and `GET /risk-reports/export/excel` (`risk-reports.export.excel`).
- Preserves the existing CSV route `risk-reports.export` and report preview.
- Shares the same report query, filters, project scope, and most-recent-completed-assessment rule across CSV, PDF, and Excel.
- Protects both new routes with the existing `reports.generate` permission.
- PDF: paginated printable risk-finding entries, with risk scores, severity and mitigation details.
- Excel: 16 report columns, header formatting, filter, frozen first row; writes untrusted values as **strings**, preventing Excel formula execution.
- No database migrations or new roles/permissions.

## Requirements — install before running tests

Two Composer packages are needed; they are intentionally installed on your project machine so Composer updates **composer.json** and **composer.lock** consistently:

```powershell
cd "C:\Users\Hala\Documents\user-story-risk-tool"
composer require dompdf/dompdf phpoffice/phpspreadsheet
```

**Do not run `composer update` for unrelated packages.** If Composer reports missing PHP extensions (e.g., `ext-zip`, `ext-gd`, `ext-mbstring`), enable the indicated extension in the PHP configuration used by Composer, then repeat. Do not use `--ignore-platform-reqs`.

## Apply patch (PowerShell)

Review `git status` and preserve local edits first. After downloading this ZIP to Downloads:

```powershell
$zip = Join-Path $env:USERPROFILE 'Downloads\sprint4_us41_pdf_excel_patch.zip'
Test-Path $zip
Expand-Archive -LiteralPath $zip -DestinationPath . -Force
```

This archive contains only 6 modified/new files and does not change the database, environment, composer files, or earlier tests.

## Verification

```powershell
php artisan optimize:clear
php artisan route:list --name=risk-reports
php artisan test --filter=RiskReportTest
php artisan test
```

Manual checks: visit `http://127.0.0.1:8000/risk-reports`, set a project/severity filter, download PDF and Excel, and compare with CSV. Also try as a role without `reports.generate` (must not allow access). Verify a record with non-ASCII text and several mitigations renders acceptably, particularly in PDF. The default PDF font supports many Unicode characters, but right-to-left Arabic shaping/layout is not independently verified.

## Notes

- Existing CSV export is unchanged.
- Both formats include **all** matching report rows, not just the first 100 displayed in the preview.
- PDF builds its contents in memory; unusually large reports may require a later chunking/background export strategy. No load/performance claims are made by this patch.
- User Story prioritization and Mitigation Execution tracking logic are unchanged.
- Automated tests must be run by the user in the real Laravel environment; only PHP syntax validation was possible while packaging.
