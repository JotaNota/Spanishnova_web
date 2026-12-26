"""Verify the compact direct-question lesson and its guarded LocalWP revision."""
import json
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
from spanishnova_render.grammar import render_html, render_markdown
from spanishnova_render.validation import validate_grammar_data

GENERATED = ROOT / "docs/content-system/generated"
SLUG = "pronombres-interrogativos"


class QuestionWordsTests(unittest.TestCase):
    def setUp(self):
        self.data = json.loads((GENERATED / f"json/grammar/{SLUG}.json").read_text(encoding="utf-8"))

    def test_generated_outputs_use_one_table_and_direct_questions(self):
        validate_grammar_data(self.data, "particle-set")
        html = render_html({"lesson_type": "particle-set"}, self.data)
        md = render_markdown({"lesson_type": "particle-set"}, self.data)
        self.assertEqual(html, (GENERATED / f"html/grammar/{SLUG}.html").read_text(encoding="utf-8"))
        self.assertEqual(md, (GENERATED / f"markdown/grammar/{SLUG}.md").read_text(encoding="utf-8"))
        self.assertEqual(html.count("<table"), 1)
        self.assertEqual(html.count("<details>"), 8)
        self.assertIn("sn-question-word-exercises", html)
        for unwanted in ("Cómo/cuándo lo usamos", "Afirmativas", "Negativas", "Completar", "Wrap Up", "indirect questions"):
            self.assertNotIn(unwanted, html)
            self.assertNotIn(unwanted, md)

    def test_choices_rotate_and_have_explicit_english_cues(self):
        selection = self.data["exercises"]["select"]
        positions = []
        for item in selection:
            self.assertIn(" (", item["prompt"])
            correct = item["answer"].split()[0].lstrip("¿")
            positions.append(item["options"].index(correct))
        self.assertEqual(positions, [0, 1, 2, 0])

    def test_manifest_selects_published_id_not_draft(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text())
        self.assertEqual(revisions[SLUG]["wp_post_id"], 7937)
        self.assertEqual(revisions[SLUG]["wp_slug"], SLUG)


if __name__ == "__main__":
    unittest.main()
