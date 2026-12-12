import unittest
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from common import load

class PilotDataTests(unittest.TestCase):
    def test_versions_have_five_stories(self):
        data = load('model_outputs.csv')
        for v in ['v4','v5']:
            self.assertEqual(5, data.loc[data.prompt_version==v,'story_id'].nunique())

    def test_reference_is_not_pretended_approved(self):
        data = load('reference_candidates.csv')
        self.assertFalse(data.status.eq('confirmed').any())

if __name__ == '__main__':
    unittest.main()
