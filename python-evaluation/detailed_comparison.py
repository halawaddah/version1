"""Descriptive, story-level comparison; never labels model outputs correct/incorrect."""
import pandas as pd
from common import load, output


def build_reports(outputs: pd.DataFrame, stories: pd.DataFrame):
    required = {'story_id', 'prompt_version', 'assessment_id', 'risk_type_as_displayed', 'probability', 'impact'}
    if not required.issubset(outputs.columns):
        raise ValueError(f'Missing model output columns: {required - set(outputs.columns)}')
    if not {'story_id', 'title'}.issubset(stories.columns):
        raise ValueError('stories.csv must contain story_id and title')
    if stories.story_id.duplicated().any():
        raise ValueError('Duplicate story IDs in stories.csv')
    if not outputs.story_id.isin(stories.story_id).all():
        raise ValueError('Model outputs contain an unknown story ID')
    if (outputs.probability.eq('') != outputs.impact.eq('')).any():
        raise ValueError('A finding cannot have only one rating')

    rows = []
    findings = []
    for (story_id, version), group in outputs.groupby(['story_id', 'prompt_version'], sort=True):
        types = list(group.risk_type_as_displayed)
        scored = int((group.probability.ne('') & group.impact.ne('')).sum())
        rows.append({
            'story_id': story_id, 'prompt_version': version,
            'assessment_ids': '; '.join(dict.fromkeys(group.assessment_id)),
            'findings': len(group), 'scored': scored, 'unscored': len(group)-scored,
            'risk_types_as_displayed': ' | '.join(types),
            'scoring_coverage_percent': round(scored * 100 / len(group), 2),
        })
        for i, (_, finding) in enumerate(group.iterrows(), 1):
            p, imp = finding.probability, finding.impact
            if p or imp:
                try:
                    pn, inn = int(p), int(imp)
                except ValueError as exc:
                    raise ValueError('Invalid noninteger risk rating') from exc
                if not 1 <= pn <= 5 or not 1 <= inn <= 5:
                    raise ValueError('Risk ratings must be within 1..5')
                score = pn * inn
            else:
                score = ''
            findings.append({
                'story_id': story_id, 'prompt_version': version,
                'assessment_id': finding.assessment_id, 'finding_index': i,
                'risk_type_as_displayed': finding.risk_type_as_displayed,
                'probability': p, 'impact': imp, 'risk_score_computed': score,
                'reference_status': 'NOT MATCHED / NOT VERIFIED',
            })
    summary = pd.DataFrame(rows).merge(stories[['story_id', 'title']], on='story_id', how='left')
    pivot = summary.pivot(index='story_id', columns='prompt_version', values=['findings', 'scored'])
    pivot.columns = [f'{item}_{version}' for item, version in pivot.columns]
    pivot = pivot.reset_index().merge(stories[['story_id', 'title']], on='story_id')
    if {'findings_v4','findings_v5','scored_v4','scored_v5'}.issubset(pivot.columns):
        pivot['findings_delta_v5_minus_v4'] = pivot.findings_v5 - pivot.findings_v4
        pivot['scored_delta_v5_minus_v4'] = pivot.scored_v5 - pivot.scored_v4
    pivot['accuracy_assessed'] = 'NO — requires approved reference and matching'
    return summary, pivot, pd.DataFrame(findings)


def main():
    summary, pivot, findings = build_reports(load('model_outputs.csv'), load('stories.csv'))
    for name, frame in [('detailed_story_versions.csv', summary),
                        ('detailed_story_deltas.csv', pivot),
                        ('detailed_findings.csv', findings)]:
        print('Saved:', output(name, frame))
    print('\nStory deltas (NOT accuracy):')
    print(pivot.to_string(index=False))


if __name__ == '__main__':
    main()
