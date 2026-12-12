import sys
import unittest
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from metrics_core import detection_metrics, rating_mae


class SyntheticMetricsTests(unittest.TestCase):
    def test_perfect_detection(self):
        self.assertEqual(detection_metrics([1, 0, 1, 0], [1, 0, 1, 0]),
                         {'precision': 1.0, 'recall': 1.0, 'f1': 1.0})

    def test_false_positive_and_false_negative(self):
        # TP=1, FP=1, FN=1 -> all metrics 0.5
        actual = detection_metrics([1, 1, 0, 0], [1, 0, 1, 0])
        for metric in ('precision', 'recall', 'f1'):
            self.assertAlmostEqual(actual[metric], 0.5)

    def test_no_positive_predictions(self):
        actual = detection_metrics([1, 0, 1], [0, 0, 0])
        self.assertEqual(actual, {'precision': 0.0, 'recall': 0.0, 'f1': 0.0})

    def test_invalid_label_length(self):
        with self.assertRaises(ValueError):
            detection_metrics([1, 0], [1])

    def test_known_mae(self):
        # Absolute errors: 1, 0, 2 -> MAE = 1
        self.assertAlmostEqual(rating_mae([4, 2, 5], [3, 2, 3]), 1.0)

    def test_invalid_rating(self):
        with self.assertRaises(ValueError):
            rating_mae([0, 2], [1, 2])

    def test_empty_ratings(self):
        with self.assertRaises(ValueError):
            rating_mae([], [])


if __name__ == '__main__':
    unittest.main()
