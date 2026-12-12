import os
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase
from unittest.mock import patch

from run_evaluation import run_all


class RunnerTests(TestCase):
    def test_missing_data_is_rejected(self):
        with TemporaryDirectory() as tmp:
            with patch.dict(os.environ, {'EVALUATION_DATA_DIR': tmp}):
                self.assertEqual(run_all(Path(tmp)), 2)

    def test_runner_executes_descriptive_scripts(self):
        with TemporaryDirectory() as tmp:
            folder = Path(tmp)
            for name in ('stories.csv', 'model_outputs.csv'):
                (folder / name).write_text('placeholder\n', encoding='utf-8')
            with patch.dict(os.environ, {'EVALUATION_DATA_DIR': tmp}):
                with patch('run_evaluation.subprocess.run') as run:
                    run.return_value.returncode = 0
                    self.assertEqual(run_all(folder), 0)
                    self.assertEqual(run.call_count, 3)

    def test_runner_stops_on_script_failure(self):
        with TemporaryDirectory() as tmp:
            folder = Path(tmp)
            for name in ('stories.csv', 'model_outputs.csv'):
                (folder / name).write_text('placeholder\n', encoding='utf-8')
            with patch.dict(os.environ, {'EVALUATION_DATA_DIR': tmp}):
                with patch('run_evaluation.subprocess.run') as run:
                    run.return_value.returncode = 1
                    self.assertEqual(run_all(folder), 1)
                    self.assertEqual(run.call_count, 1)
