# US-31 — Mitigation Execution Tracking (Sprint 4)

This patch is based on `sprint4-execution-current.zip` and adds execution tracking **separately** from AI recommendation approval.

## Added functionality

- A single execution record per approved mitigation recommendation (`risk_mitigation_executions`).
- Statuses: `not_started`, `in_progress`, `blocked`, and `completed`.
- Chronological, reasoned changes (`risk_mitigation_execution_audits`), including actor, old status and new status.
- Completion and start timestamps, with reopen support.
- Protected activation and update routes, guarded by the new `mitigations.execute` permission.
- Start/update forms and execution history in the User Story's existing mitigation section.
- Progress changes are blocked while the recommendation is no longer approved; existing execution history is kept.
- Validation prevents duplicate activation, unchanged status submissions, invalid statuses, and cross-story/finding access.

## Files

- New: `database/migrations/2026_12_13_000001_create_mitigation_executions.php`
- New: `app/Models/RiskMitigationExecution.php`
- New: `app/Models/RiskMitigationExecutionAudit.php`
- New: `app/Services/RiskMitigationExecutionService.php`
- New: `app/Http/Controllers/RiskMitigationExecutionController.php`
- New: `tests/Feature/RiskMitigationExecutionTest.php`
- Modified: `app/Models/RiskMitigation.php`, `app/Http/Controllers/UserStoryController.php`, `routes/web.php`, `database/seeders/PermissionSeeder.php`, and `resources/views/user-stories/partials/risk-mitigations.blade.php`.

## Installation

Make a backup or Git commit of any local changes to modified files. From the Laravel project root:

```powershell
Expand-Archive -LiteralPath "$env:USERPROFILE\Downloads\sprint4_us31_execution_tracking_patch.zip" -DestinationPath . -Force
php artisan test --filter=RiskMitigationExecutionTest
php artisan test
php artisan migrate:status
```

If both test commands pass and the migration is pending, back up PostgreSQL and run:

```powershell
php artisan migrate
php artisan db:seed --class=PermissionSeeder
```

Assign `mitigations.execute` to the appropriate role via **Roles & Permissions**. Do **not** rerun `RolePermissionSeeder`, which synchronizes existing role permissions.

Use an approved recommendation to activate tracking. Users need `mitigations.execute`; holding `mitigations.manage` alone is intentionally not sufficient. Progress statuses are distinct from the recommendation's approval status.

## Limits and follow-up

This implements the core scope of US-31's execution progress/status updates. It does **not** automatically verify that a mitigation is effective, assign work to specific developers, create task deadlines, or compute an overall User Story priority. The tracker records human-reported status, not objective implementation evidence.

Tests have been **syntax-checked**, not run against your application's installed dependencies or PostgreSQL. Run the full tests before migration and deployment.
