# US-35 & US-39 — Risk-Based User Story Prioritization

## Implemented
- A User Story's **risk priority** is the highest valid individual Risk Score from its **latest completed** assessment (maximum-risk rule). Uses existing Low (1–4), Medium (5–9), High (10–16), Critical (17–25) severity bands.
- Unscored-only stories remain **Unscored**. A mixture of scored and unscored risks uses the highest scored risk and **also shows the count of unscored findings**; therefore priority is provisional when information is missing.
- Risk Dashboard includes a story priority table, sorted descending by risk score, and shows story priority in both risk-finding listings and matrix cell drill-down.
- Project filter scopes priorities; severity and review-status filters only filter individual visible findings and **do not change a story's overall priority**.
- No database migration, existing risk score changes, or new permissions. Existing dashboard permission applies.

## Limitations / definition
- Risk priority is a **risk exposure indicator**, not a general Product Owner backlog rank or automatic backlog reorder.
- Stories without risk findings (even if their assessment completed) are not listed in the story-priority table.
- No changes to the user story status or Taiga priorities.

## Installation
From your project root, after backing up/staging local changes, extract the zip preserving paths.

```powershell
php artisan test --filter=RiskDashboardTest
php artisan test
php artisan optimize:clear
```

Open `/risk-dashboard`, verify the User Story Risk Priority table and select a matrix cell to see Story Priority in drilldown. No migration or permission seed required.

## Verification
PHP syntax validated locally. Laravel integration tests must be run in your environment (vendor/database not included in git archive).
