# Laravel → Python Evaluation (Phase 3)

This patch **adds a read-only Artisan command**; it does not modify assessment results, prompt versions, scores, or human reviews.

## Installation

Copy these files into the matching paths in your Laravel project:

- `app/Console/Commands/ExportRiskEvaluation.php` (new)
- `tests/Feature/ExportRiskEvaluationTest.php` (new)
- `python-evaluation/README_LARAVEL_EXPORT.md` (this file)

Laravel 11+ automatically registers commands in `app/Console/Commands` in the standard application skeleton. No route, migration, or model change is required.

From the project root (PowerShell):

```powershell
php artisan list | findstr export-evaluation
php artisan test --filter=ExportRiskEvaluationTest
php artisan risk:export-evaluation --assessment-ids=48,49,50,51,52,53,54,55,56,57
```

The optional `--assessment-ids` filter is recommended for comparing the ten pilot assessments. Without it, all completed assessments will be exported. Outputs are written to `python-evaluation/data/laravel_export/`.

> **Important:** This exported dataset uses actual Laravel IDs (`DB-<id>`), not the manual pilot IDs (`US-01` to `US-05`). Never mix the two without a verified mapping. Do not overwrite or merge the curated pilot files.

## Run your existing Python scripts against the new export

From the `python-evaluation` folder:

```powershell
$env:EVALUATION_DATA_DIR = (Resolve-Path ".\data\laravel_export").Path
.\.venv\Scripts\python.exe compare_prompts.py
.\.venv\Scripts\python.exe detailed_comparison.py
.\.venv\Scripts\python.exe scoring_distribution.py
Remove-Item Env:\EVALUATION_DATA_DIR
```

For this to work, also apply the small `common.py` change included in this package (environment-variable support). It leaves the existing pilot defaults unchanged.

## Export format

- `stories.csv` — story ID, title, project, description, acceptance criteria (blank because no separate field is stored), Taiga reference.
- `model_outputs.csv` — columns compatible with your existing Python scripts.
- `finding_details.csv` — risk text, evidence, IDs, model, and traceability field `rating_source`.

**Safety:** Model scores are read from the saved original `raw_response`, not from human-edited `RiskFinding` fields. A `finding_id` is included only when the original type and description match exactly one current finding. For legacy assessments lacking raw JSON, ratings are blank and `rating_source=unavailable`; exclude those rows from score-coverage conclusions. `rating_source=original_raw_response` marks trusted original model outputs.

**Privacy:** Source User Stories and risk descriptions may contain confidential information. CSVs are local outputs; do not commit them to a public repository or distribute without permission. The command never exports credentials, API keys, user passwords, or user identities. Reports remain descriptive until independent reference labels exist.

**Scope:** Completed assessments with zero findings still appear in `stories.csv` but not `model_outputs.csv` (the current analysis scripts cannot represent zero-finding assessments). This does not imply zero-risk accuracy. Only compare versions when each version was actually run for the relevant story.
