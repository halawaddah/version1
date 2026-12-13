# Sprint 4 — US-38 Matrix Risk Details

This patch completes the **matrix-cell drill-down** of the existing Risk Dashboard.

## Changes
- Every 5×5 matrix cell is a keyboard-accessible link to the same dashboard route with `matrix_probability` and `matrix_impact` GET filters.
- Clicking a cell displays a **Matrix Risk Details** table below the matrix, listing all relevant risks, P/I, score, severity, review status, and links to the originating User Story.
- Dashboard project/severity/review filters are preserved. Selecting a matrix cell does not change the headline summary counts or overall matrix.
- Selected-cell results are independent of the dashboard's first-100 general findings display limit.
- Invalid/partial matrix coordinates are rejected, and the existing dashboard permission remains in effect.
- No migration, no new routes, no change to risk scoring or AI providers.

## Install
From your Laravel project root, back up changes before extracting the ZIP into the project root. Review staged differences before committing.

## Test
```powershell
php artisan test --filter=RiskDashboardTest
php artisan test
php artisan route:list --name=risk-dashboard
```

## Manual acceptance check
1. Sign in with a user having `dashboard.risks.view`.
2. Visit `/risk-dashboard`, choose a nonempty matrix cell, and inspect the `Matrix Risk Details` table.
3. Verify matching P/I/score and the originating User Story link.
4. Verify project/severity/review filters are preserved, and `Clear cell selection` resets just the selected cell.
5. Select an empty cell; it should display an empty-state message.

**Note:** This implements US-38 drill-down, not US-35/US-39 cross-story priority aggregation or real-time WebSocket updates.
