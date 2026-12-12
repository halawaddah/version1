# Sprint 4 — Mitigation Human Review and Approval

This patch extends the **existing** mitigation generation and display feature.

## Workflow

- AI recommendations start with `status=draft` (unchanged).
- A permitted editor (`mitigations.manage`) must make a **real textual revision** and explain why. The recommendation transitions to `pending`, and a `risk_mitigation_audits` record stores old/new values, actor, reason and timestamp.
- A **different permitted user** (`mitigations.approve`) can approve a pending recommendation with a reason. The service prevents anyone who has ever edited **that recommendation** from approving it.
- Revising an approved recommendation revokes its approval and creates a new audit record.
- The service enforces assessment completion, row locking and database transactions. Controllers verify the user story → risk finding → mitigation relationship before writing.
- Existing risk finding scoring/review and the AI generation service are not changed.

## Files

- New: `database/migrations/2026_12_12_000002_add_mitigation_review.php`
- New: `app/Models/RiskMitigationAudit.php`
- New: `app/Services/RiskMitigationReviewService.php`
- New: `app/Http/Controllers/RiskMitigationReviewController.php`
- New: `tests/Feature/RiskMitigationReviewTest.php` (8 tests)
- Updated: `app/Models/RiskMitigation.php`, `routes/web.php`, `resources/views/user-stories/partials/risk-mitigations.blade.php`, `app/Http/Controllers/UserStoryController.php`, `database/seeders/PermissionSeeder.php`, `database/seeders/RolePermissionSeeder.php`.

## Install / checks

1. Back up the project and DB, and inspect `git status` before extracting the patch into the Laravel project root.
2. Check the patched files are present, then run `php artisan test --filter=RiskMitigationReviewTest` and `php artisan test`.
3. Run `php artisan migrate:status`; after backup, run `php artisan migrate` to add the audit table and review fields.
4. Add the new permission without synchronizing existing role assignments: `php artisan db:seed --class=PermissionSeeder`. This seeder uses `updateOrCreate` for permissions. **Do not rerun** `RolePermissionSeeder` without checking the current roles, because it syncs role permissions.
5. In the role management UI, assign `mitigations.approve` to an independent reviewer and ensure the editor has `mitigations.manage`. The included `RolePermissionSeeder` update is for fresh installs only. The same human must not revise and approve a given mitigation.
6. Open a story's completed risk assessment and test editing, independent approval and history. External AI calls are not required for this test if drafts already exist.

**Caveat:** Syntax checking is complete; Laravel tests could not be run in the archive environment because `vendor/autoload.php` is absent. Test results on the target installation are required. This patch does not implement the risk dashboard, risk matrix or export reports.
