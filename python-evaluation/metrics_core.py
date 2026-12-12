"""Metric formulas for SYNTHETIC/unit testing only in the pilot.

Do not use these helpers as a substitute for independently adjudicated,
matched references in real evaluation data.
"""
from sklearn.metrics import precision_recall_fscore_support, mean_absolute_error


def detection_metrics(y_true, y_pred):
    """Binary one-to-one decision metrics, with zero_division=0."""
    truth, predictions = list(y_true), list(y_pred)
    if not truth or len(truth) != len(predictions):
        raise ValueError('Nonempty, equal-length truth and predictions required')
    if any(x not in (0, 1) for x in truth + predictions):
        raise ValueError('Binary labels 0/1 only')
    precision, recall, f1, _ = precision_recall_fscore_support(
        truth, predictions, average='binary', zero_division=0
    )
    return {'precision': float(precision), 'recall': float(recall), 'f1': float(f1)}


def rating_mae(reference, model):
    """MAE on explicitly matched, approved risk ratings only."""
    ref, pred = list(reference), list(model)
    if not ref or len(ref) != len(pred):
        raise ValueError('Nonempty equal-length ratings required')
    for x in ref + pred:
        if isinstance(x, bool) or not isinstance(x, int) or not 1 <= x <= 5:
            raise ValueError('Ratings must be integers in range 1..5')
    return float(mean_absolute_error(ref, pred))
