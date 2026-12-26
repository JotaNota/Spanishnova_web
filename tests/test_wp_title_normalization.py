"""Regression checks for the reviewed bulk title inventory."""
import csv
import json
from pathlib import Path
import sys
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
from apply_wp_titles import MANIFEST, load_manifest


class TitleNormalizationTests(unittest.TestCase):
    def test_reviewed_inventory(self):
        rows = load_manifest(MANIFEST)
        self.assertEqual(len(rows), 289)
        prefixes = {"grammar": "🧩", "vocabulary": "🔤", "practice": "🎯",
                    "conversations": "💬", "readings": "📖"}
        for row in rows:
            self.assertTrue(row["current_title"].strip())
            allowed = (prefixes[row["cpt"]] + " ", "🎙️ ") if row["cpt"] == "conversations" else (prefixes[row["cpt"]] + " ",)
            self.assertTrue(row["proposed_title"].startswith(allowed))
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "duplicate.json"
            path.write_text(json.dumps([rows[0], rows[0]]), encoding="utf-8")
            with self.assertRaises(ValueError):
                load_manifest(path)

    def test_matching_roadmap_titles(self):
        records = {row["post_id"]: row for row in load_manifest(MANIFEST)}
        for kind in ("grammar", "vocabulary", "practice", "reading", "conversation"):
            path = ROOT / "docs/content-system/roadmaps" / (kind + "-roadmap.csv")
            with path.open(encoding="utf-8-sig", newline="") as file:
                for row in csv.DictReader(file):
                    post_id = row.get("wp_post_id", "")
                    current = records.get(int(post_id)) if post_id.isdigit() else None
                    expected_type = {"reading": "readings", "conversation": "conversations"}.get(kind, kind)
                    if current and current["slug"] == row.get("wp_slug") and current["cpt"] == expected_type:
                        self.assertEqual(row.get("public_title", row.get("title")), current["proposed_title"])

    def test_preflight_and_reverse_backup_precede_writes(self):
        php = (ROOT / "scripts/spanishnova_upload/local_upload.php").read_text(encoding="utf-8")
        section = php.split("/* Apply the reviewed title inventory", 1)[1].split("/* Title-only review", 1)[0]
        self.assertIn("$post->post_title !== $row['current_title']", section)
        self.assertIn("$result['blocked'] || empty($input['apply_titles'])", section)
        self.assertLess(section.index("file_put_contents"), section.index("wp_update_post"))
        self.assertIn("'proposed_title' => $post->post_title", section)
        self.assertIn("wp_slash(['ID' => $id, 'post_title' => $row['proposed_title']])", section)
        self.assertIn("$saved->post_content !== $post->post_content", section)
        self.assertIn("$saved->post_name !== $post->post_name", section)


if __name__ == "__main__":
    unittest.main()
