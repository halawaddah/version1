"""Compare risk scores only if verified per-finding matches and ratings exist.

No automatic matching by risk type: one story may contain multiple risks.
"""
from common import load


def main():
    refs = load('reference_candidates.csv')
    links = load('finding_matches.csv')
    if (refs.status != 'confirmed').any() or links.empty:
        print('MAE WITHHELD: ratings are provisional and/or finding-to-reference matching is missing.')
        return
    print('MAE WITHHELD until individual model findings are matched to confirmed reference risks with approved numeric ratings.')


if __name__ == '__main__':
    main()
