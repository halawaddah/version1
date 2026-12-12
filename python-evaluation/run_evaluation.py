"""Run all offline reports for an existing Laravel export or pilot dataset.

No database changes, no LLM calls, and no unapproved accuracy claims.
"""
from __future__ import annotations

import os
from pathlib import Path
import subprocess
import sys

ROOT = Path(__file__).resolve().parent
REPORTS = (
    'compare_prompts.py',
    'detailed_comparison.py',
    'scoring_distribution.py',
)
METRICS = ('evaluate_detection.py', 'evaluate_scoring.py')


def run_all(root: Path = ROOT) -> int:
    data_dir = Path(os.environ.get('EVALUATION_DATA_DIR', str(root / 'data'))).resolve()
    if not data_dir.is_dir():
        print(f'ERROR: Data directory does not exist: {data_dir}', file=sys.stderr)
        return 2
    required = ('stories.csv', 'model_outputs.csv')
    missing = [name for name in required if not (data_dir / name).is_file()]
    if missing:
        print(f'ERROR: Missing data file(s): {", ".join(missing)} in {data_dir}', file=sys.stderr)
        return 2

    print(f'Evaluation data: {data_dir}', flush=True)
    for script in REPORTS:
        print(f'\n=== {script} ===', flush=True)
        result = subprocess.run([sys.executable, str(root / script)], cwd=root, check=False)
        if result.returncode:
            print(f'ERROR: {script} failed (exit code {result.returncode}).', file=sys.stderr)
            return result.returncode

    # Reference files are intentionally not synthesized or automatically approved.
    reference_names = ('reference_candidates.csv', 'finding_matches.csv')
    if all((data_dir / name).is_file() for name in reference_names):
        for script in METRICS:
            print(f'\n=== {script} (may withhold unapproved metrics) ===', flush=True)
            result = subprocess.run([sys.executable, str(root / script)], cwd=root, check=False)
            if result.returncode:
                print(f'ERROR: {script} failed (exit code {result.returncode}).', file=sys.stderr)
                return result.returncode
    else:
        print('\nAccuracy metrics withheld: no complete reference/matching files in selected data directory.')
    print('\nReports generated. Counts and rating distributions are descriptive, NOT detection accuracy.')
    return 0


if __name__ == '__main__':
    raise SystemExit(run_all())
