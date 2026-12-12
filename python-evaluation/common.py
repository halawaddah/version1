"""Shared input handling for offline evaluation (pilot default; optional Laravel export)."""
import os
from pathlib import Path
import pandas as pd

BASE = Path(__file__).resolve().parent
DATA = BASE / 'data'
REPORTS = BASE / 'reports'


def load(name: str) -> pd.DataFrame:
    # Opt-in export, without overwriting the original pilot CSVs.
    source = Path(os.environ.get('EVALUATION_DATA_DIR', str(DATA))).resolve()
    if name not in {'stories.csv', 'model_outputs.csv', 'reference_candidates.csv', 'finding_matches.csv'}:
        raise ValueError('Unexpected evaluation filename')
    return pd.read_csv(source / name, dtype=str, keep_default_na=False, encoding='utf-8-sig')


def output(name: str, df: pd.DataFrame) -> Path:
    REPORTS.mkdir(exist_ok=True)
    destination = REPORTS / name
    df.to_csv(destination, index=False, encoding='utf-8-sig')
    return destination


def number(value):
    if pd.isna(value) or str(value).strip() == '':
        return None
    return int(value)
