"""Descriptive rating distributions. A missing rating is NOT a zero score."""
import pandas as pd
from common import load, output


def distributions(outputs: pd.DataFrame):
    required = {'prompt_version', 'probability', 'impact'}
    if not required.issubset(outputs.columns):
        raise ValueError(f'Missing columns: {required - set(outputs.columns)}')
    if (outputs.probability.eq('') != outputs.impact.eq('')).any():
        raise ValueError('Probability and impact must be jointly present or missing')
    scored = outputs.probability.ne('')
    for col in ('probability', 'impact'):
        series = pd.to_numeric(outputs.loc[scored, col], errors='coerce')
        if series.isna().any() or (~series.between(1, 5)).any() or (series.mod(1) != 0).any():
            raise ValueError(f'Invalid {col}; expected integer in range 1..5')
    scores = outputs.loc[scored].copy()
    scores['probability'] = scores.probability.astype(int)
    scores['impact'] = scores.impact.astype(int)
    scores['risk_score'] = scores.probability * scores.impact

    versions = sorted(outputs.prompt_version.unique())
    summary = []
    distribution = []
    for version in versions:
        subset = outputs[outputs.prompt_version == version]
        s = scores[scores.prompt_version == version]
        total = len(subset)
        summary.append({
            'prompt_version': version, 'findings': total, 'scored': len(s),
            'unscored': total-len(s),
            'coverage_percent': round(100*len(s)/total, 2) if total else None,
            'mean_probability_scored_only': round(s.probability.mean(), 2) if len(s) else None,
            'mean_impact_scored_only': round(s.impact.mean(), 2) if len(s) else None,
            'mean_risk_score_scored_only': round(s.risk_score.mean(), 2) if len(s) else None,
        })
        for rating in range(1, 6):
            distribution.append({
                'prompt_version': version, 'rating': rating,
                'probability_count': int((s.probability == rating).sum()),
                'impact_count': int((s.impact == rating).sum()),
            })
    return pd.DataFrame(summary), pd.DataFrame(distribution)


def main():
    summary, distribution = distributions(load('model_outputs.csv'))
    print('Scoring distribution (descriptive ONLY):')
    print(summary.to_string(index=False))
    for name, frame in [('scoring_distribution_summary.csv', summary),
                        ('rating_frequencies.csv', distribution)]:
        print('Saved:', output(name, frame))


if __name__ == '__main__':
    main()
