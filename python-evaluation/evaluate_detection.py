"""Evaluate risk detection only from explicitly reviewed, one-to-one matching.

Unresolved candidate risks and unmatched model findings prevent accuracy
calculation. This is intentional; absent adjudication is not a false positive.
"""
from common import load, output
import pandas as pd


def main():
    outputs = load('model_outputs.csv')
    refs = load('reference_candidates.csv')
    links = load('finding_matches.csv')
    required = {'assessment_id','finding_index','reference_id','match_status'}
    if not required.issubset(links.columns):
        raise ValueError('finding_matches.csv is missing required columns')
    if not refs.status.isin(['confirmed','rejected','pending','needs_review']).all():
        raise ValueError('Unknown reference status')
    if not (refs.status.isin(['confirmed','rejected']).all()):
        print('Detection metrics WITHHELD: reference candidates not fully adjudicated.')
        print('Next: independently confirm or reject candidate risks and assess missing risks.')
        return
    # To avoid silently treating undiscovered reference risks as negatives,
    # confirmed cases also require complete one-to-one matching annotation.
    if len(links) != len(outputs):
        print('Detection metrics WITHHELD: annotate each AI finding in finding_matches.csv.')
        return
    print('Detection scoring requires approved reference matching protocol; not enabled for this pilot.')
    print('No precision/recall/F1 were calculated.')


if __name__ == '__main__':
    main()
