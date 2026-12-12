# Sprint 4 – AI Mitigation Generation (service layer)

## Before applying
This patch assumes `sprint4_mitigation_patch.zip` has already been installed and migrated. It does **not** include its model or migration. Back up modified provider files before merging.

## Files
- `app/Services/AI/Contracts/StructuredOutputProviderInterface.php` (new)
- `app/Services/AI/RiskMitigationGenerationService.php` (new)
- `app/Services/AI/Providers/OpenAiProvider.php` (modified; original risk analysis still delegates to the same schema)
- `app/Services/AI/Providers/GeminiProvider.php` (modified; original risk analysis remains with its original instruction)
- `tests/Feature/RiskMitigationGenerationServiceTest.php` (new)

## Test from Laravel root
```powershell
php artisan test --filter=RiskMitigationGenerationServiceTest
php artisan test --filter=RiskMitigationPersistenceTest
php artisan test
```

No routes, UI controls, or permissions are enabled in this patch. Do **not** use Tinker to expose this generation endpoint to untrusted users. The caller must enforce authorization when a controller is added. This service only creates `draft` recommendations, never approvals. No direct database changes other than inserting draft recommendations when called explicitly.

## Key design note
Both existing AI provider implementations were previously hardwired to the risk assessment JSON schema. Simply calling their `analyze()` methods for mitigations would fail schema expectations. This patch adds `generateStructured()` while keeping `analyze()` returning the *same* risk assessment format. Review original provider customizations before overwriting those two files on your computer.
