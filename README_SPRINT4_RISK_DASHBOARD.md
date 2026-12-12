# Sprint 4 — Risk Dashboard & 5×5 Risk Matrix

## Scope
- New read-only `/risk-dashboard` route, protected by existing `dashboard.risks.view` permission.
- Sidebar entry is shown only to users with permission.
- The dashboard counts findings from the latest **completed** assessment for each User Story (by greatest assessment ID). Earlier versions are not double-counted; a failed newer assessment does not replace the latest completed one.
- Probability × Impact is displayed as a 5×5 count matrix; severity bands match the existing `RiskScoringService`: Low 1–4, Medium 5–9, High 10–16, Critical 17–25.
- Findings without complete, internally consistent 1–5 probability and impact ratings are classified as **Unscored**, never Low.
- Filters: project, severity (including Unscored), and finding review status (pending/approved). Summary cards, matrix and table share the same filter scope.
- Table shows first 100 findings; aggregate totals still account for all matching findings. Assessment history and mitigation records are unchanged.

## Files
- NEW: `app/Http/Controllers/RiskDashboardController.php`
- NEW: `resources/views/risk-dashboard/index.blade.php`
- NEW: `tests/Feature/RiskDashboardTest.php` (6 tests)
- UPDATED: `routes/web.php`
- UPDATED: `resources/views/components/sidebar.blade.php`

## Installation
Extract the ZIP at the Laravel project root, backing up local modifications to routes and sidebar beforehand. No migration is required.

```powershell
php artisan test --filter=RiskDashboardTest
php artisan test
php artisan route:list --name=risk-dashboard
```

The `dashboard.risks.view` permission is already defined in `PermissionSeeder`, but it may not be assigned to any role in existing deployments. Assign it explicitly to the appropriate role in the role management UI. **Do not run RolePermissionSeeder** simply to enable this page because it uses `sync` and can overwrite custom role permissions.

## Notes
- No live OpenAI/Gemini calls are made by the dashboard.
- This is descriptive, not AI detection accuracy.
- The included PHP files pass `php -l`; full Laravel tests must run on the user's machine with dependencies and configured test DB.
- For very large datasets, consider replacing the chunked PHP aggregation with a database-side query. This iteration intentionally avoids introducing new tables or migrations.
