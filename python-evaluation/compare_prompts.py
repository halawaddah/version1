"""Descriptive comparisons only. Counts / scoring coverage are NOT accuracy."""
from common import load, output
import pandas as pd


def main():
    outputs = load('model_outputs.csv')
    expected = {'story_id','prompt_version','assessment_id','risk_type_as_displayed','probability','impact'}
    if not expected.issubset(outputs.columns):
        raise ValueError(f'Missing model output columns: {expected - set(outputs.columns)}')
    for name in ('probability', 'impact'):
        values = pd.to_numeric(outputs[name], errors='coerce')
        present = outputs[name].str.strip().ne('')
        if (present & (~values.between(1, 5) | values.mod(1).ne(0))).any():
            raise ValueError(f'Invalid {name} ratings found')
    if (outputs.probability.eq('') != outputs.impact.eq('')).any():
        raise ValueError('Both ratings must be present, or neither')
    outputs['scored'] = outputs.probability.ne('') & outputs.impact.ne('')
    grouped = outputs.groupby(['story_id','prompt_version'], as_index=False).agg(
        findings=('risk_type_as_displayed','size'),scored=('scored','sum'))
    grouped['scoring_coverage_percent'] = (100*grouped.scored/grouped.findings).round(2)
    totals = grouped.groupby('prompt_version',as_index=False)[['findings','scored']].sum()
    totals['scoring_coverage_percent'] = (100*totals.scored/totals.findings).round(2)
    print('Per-story descriptive summary:\n',grouped.to_string(index=False))
    print('\nVersion totals (not accuracy):\n',totals.to_string(index=False))
    print('Saved:',output('per_story_summary.csv',grouped))
    print('Saved:',output('version_summary.csv',totals))


if __name__ == '__main__':
    main()
