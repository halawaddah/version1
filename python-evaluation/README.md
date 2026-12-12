# Python Evaluation Module — Pilot

This is an **offline** module. It does not connect to Taiga, Laravel, PostgreSQL, or any LLM API, and it **never changes assessment records**.

## Data

- `data/stories.csv`: the five pilot User Stories (existing source data).
- `data/model_outputs.csv`: 12 extracted model findings from v4 and v5; fields are limited to type and ratings, **not full evidence or explanations**.
- `data/reference_candidates.csv`: six provisional candidate risks; `pending` and `needs_review` are **not** approved reference labels. Numeric ratings in pending rows are **provisional**.
- `data/finding_matches.csv`: empty one-to-one linkage template, not automatic text similarity.

The current findings data cannot support evidence-validity, semantic coverage, or reliable detection metrics without fuller original outputs and annotation.

## Setup (Windows PowerShell)

```powershell
cd "C:\Users\Hala\Documents\user-story-risk-tool\python-evaluation"
py -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe compare_prompts.py
.\.venv\Scripts\python.exe evaluate_detection.py
.\.venv\Scripts\python.exe evaluate_scoring.py
.\.venv\Scripts\python.exe -m unittest discover -s tests -v
```

## Output & limits

`compare_prompts.py` produces two descriptive CSV reports. These can be run now. Detection and scoring scripts refuse to report precision, recall, F1, or MAE until approved references and explicit matching are available. This is deliberate, as requested: the expert rubric and verification stage are deferred.

Do not interpret coverage as accuracy. Don't use pilot stories on which v5 was developed for independent final testing. Avoid committing private stories or credentials to public repositories. `.venv` and `reports` may be ignored in Git.

## Phase 2: detailed reports and formula self-tests

Run the additional commands after installing dependencies:

```powershell
.\.venv\Scripts\python.exe detailed_comparison.py
.\.venv\Scripts\python.exe scoring_distribution.py
.\.venv\Scripts\python.exe -m unittest discover -s tests -v
```

New report files in `reports/`:

- `detailed_story_versions.csv`: per-story counts, versions, and finding names as displayed.
- `detailed_story_deltas.csv`: side-by-side v4/v5 counts and changes.
- `detailed_findings.csv`: individual risk types and arithmetic risk scores (only when both ratings exist).
- `scoring_distribution_summary.csv`: scored/unscored counts and averages computed **over scored findings only**.
- `rating_frequencies.csv`: frequency of ratings 1–5 by version for probability and impact.

`metrics_core.py` implements precision, recall, F1, and MAE formulas; tests use **synthetic known-answer data only**. The existing `evaluate_detection.py` and `evaluate_scoring.py` intentionally continue withholding real pilot accuracy metrics until independent labels and matching exist. Numerical comparisons of different sets of findings must not be read as improvements in accuracy.
