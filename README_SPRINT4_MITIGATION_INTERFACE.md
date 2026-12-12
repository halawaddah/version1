# Sprint 4 — Mitigation generation interface (drafts only)

This patch adds a protected POST endpoint and a reusable Blade partial in the existing
User Story → Risk Assessment Results view. It **does not implement mitigation approval**.

## Files

- New `app/Http/Controllers/RiskMitigationController.php`
- New `resources/views/user-stories/partials/risk-mitigations.blade.php`
- New `tests/Feature/RiskMitigationControllerTest.php`
- Modified `routes/web.php`, `app/Http/Controllers/UserStoryController.php`,
  `resources/views/user-stories/partials/ai-assessment.blade.php`
- Modified `database/seeders/RolePermissionSeeder.php` to include `mitigations.manage`
  for **system-analyst** on fresh role seeding.

## Permissions

For an existing database, use the **Roles & Permissions** admin interface to grant
`mitigations.manage` to the intended System Analyst role. The permission already
exists in `PermissionSeeder`. **Do not rerun `RolePermissionSeeder` without reviewing
its `sync()` behavior**, which can replace customized role assignments.

## Checks

Run these from project root:

```powershell
php artisan test --filter=RiskMitigationControllerTest
php artisan test
php artisan route:list --name=risk-mitigations
```

No migration is needed: `risk_mitigations` was created in the previous stage.
Recommendations stay in `draft`; the Review & Approval workflow must be added and
tested separately. An inactive model, malformed LLM output, missing config or duplicate
existing mitigations yields a visible error without replacing previous drafts.
