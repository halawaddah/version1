# Sprint 4 — Risk Reports (preview and CSV)

This patch adds read-only risk reporting with filters and CSV export.

- **Scope:** Latest completed assessment per User Story, as in Risk Dashboard. History is preserved but excluded from these current-state reports.
- **Rows:** One row per finding/mitigation; if a finding has zero mitigations, one row with `mitigation_status=none`. Multiple mitigation rows are **not** multiple distinct risks.
- **Scoring:** A finding is `Unscored` unless both probability and impact are 1–5 and match its persisted score. No missing rating is treated as Low.
- **Filters:** Project, severity, finding review, mitigation status (`none`, `draft`, `pending`, `approved`).
- **Permissions:** `reports.generate` protects both page and CSV download. Grant it through role management; do **not** run RolePermissionSeeder on customized roles.
- **CSV:** UTF-8 with BOM, escaped via `fputcsv`; spreadsheet formula-like values are prefixed with an apostrophe. Preview shows max 100 rows; export streams all matches.
- **No migration or provider changes** required.

## Install (PowerShell from Laravel project root)

```powershell
Expand-Archive -LiteralPath "$env:USERPROFILE\Downloads\sprint4_risk_reports_patch.zip" -DestinationPath . -Force
php artisan test --filter=RiskReportTest
php artisan test
php artisan route:list --name=risk-reports
```

Open `http://127.0.0.1:8000/risk-reports` as a user with `reports.generate`. Preview and download must be manually tested with live data. No statements of AI accuracy are produced.
