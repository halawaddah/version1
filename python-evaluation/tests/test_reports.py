import sys
import unittest
from pathlib import Path
import pandas as pd
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from detailed_comparison import build_reports
from scoring_distribution import distributions
from common import load


class DescriptiveReportTests(unittest.TestCase):
    def test_pilot_distribution_counts(self):
        summ, freq = distributions(load('model_outputs.csv'))
        counts = {r.prompt_version: (r.findings, r.scored) for r in summ.itertuples()}
        self.assertEqual(counts, {'v4': (7, 2), 'v5': (5, 3)})
        self.assertEqual(int(freq.probability_count.sum()), 5)

    def test_pilot_detailed_deltas(self):
        summary, pivot, findings = build_reports(load('model_outputs.csv'), load('stories.csv'))
        self.assertEqual(len(summary), 10)
        self.assertEqual(len(pivot), 5)
        self.assertEqual(len(findings), 12)
        self.assertTrue((pivot.accuracy_assessed.str.startswith('NO')).all())

    def test_partial_rating_rejected(self):
        bad = pd.DataFrame([{'prompt_version':'v5','probability':'3','impact':''}])
        with self.assertRaises(ValueError):
            distributions(bad)

    def test_out_of_bounds_rejected(self):
        bad = pd.DataFrame([{'prompt_version':'v5','probability':'6','impact':'3'}])
        with self.assertRaises(ValueError):
            distributions(bad)


if __name__ == '__main__':
    unittest.main()
