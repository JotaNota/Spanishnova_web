"""The title inventory is read-only and preserves IDs, slugs and original WP titles."""
import csv
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
from export_wp_titles import export_csv


class TitleExportTests(unittest.TestCase):
    def test_export_preserves_titles_and_never_overwrites(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "titles.csv"
            rows = [
                {"post_id": 8, "cpt": "vocabulary", "slug": "places", "current_title": "Vocab: lugares"},
                {"post_id": 7, "cpt": "grammar", "slug": "ser", "current_title": "SER — identidad, descripción"},
            ]
            self.assertEqual(export_csv(path, rows), 2)
            with path.open(encoding="utf-8-sig", newline="") as handle:
                exported = list(csv.DictReader(handle))
            self.assertEqual([r["post_id"] for r in exported], ["7", "8"])
            self.assertEqual(exported[0]["current_title"], rows[1]["current_title"])
            self.assertTrue(all(not r["proposed_title"] for r in exported))
            with self.assertRaises(FileExistsError):
                export_csv(path, rows)

    def test_duplicates_block_export(self):
        row = {"post_id": 7, "cpt": "grammar", "slug": "ser", "current_title": "SER"}
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "titles.csv"
            with self.assertRaises(ValueError):
                export_csv(path, [row, row])
            self.assertFalse(path.exists())

    def test_php_inventory_has_no_write_operations(self):
        php = (ROOT / "scripts/spanishnova_upload/local_upload.php").read_text(encoding="utf-8")
        inventory = php.split("/* Read-only title inventory", 1)[1].split("function sn_find_post", 1)[0]
        self.assertIn("post_status = 'publish'", inventory)
        self.assertIn("post_title AS current_title", inventory)
        self.assertNotIn("wp_update_post", inventory)
        self.assertNotIn("wp_insert_post", inventory)
        self.assertNotIn("post_content", inventory)


if __name__ == "__main__":
    unittest.main()
