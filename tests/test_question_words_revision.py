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

    def test_generated_outputs_follow_the_a1_format(self):
        validate_grammar_data(self.data, "particle-set")
        html = render_html({"lesson_type": "particle-set"}, self.data)
        md = render_markdown({"lesson_type": "particle-set"}, self.data)
        self.assertEqual(html, (GENERATED / f"html/grammar/{SLUG}.html").read_text(encoding="utf-8"))
        self.assertEqual(md, (GENERATED / f"markdown/grammar/{SLUG}.md").read_text(encoding="utf-8"))
        self.assertEqual(html.count("<table"), 6)
        self.assertEqual(html.count("<details>"), 16)
        self.assertIn("sn-question-word-exercises", html)
        for unwanted in ("Cómo/cuándo lo usamos", "Afirmativas", "Negativas", "Completar", "Wrap Up", "Oraciones", "indirect", "viene", "esperas", "necesitas", "prefieres", "cuesta", "tienes"):
            self.assertNotIn(unwanted, html)
            self.assertNotIn(unwanted, md)

    def test_sections_keep_one_order(self):
        self.assertEqual([section["id"] for section in self.data["sections"]], ["overview", "formas", "preguntas"])

    def test_choices_rotate(self):
        positions = []
        for item in self.data["exercises"]["select"]:
            question = item["prompt"].split(" — ")[0]
            filled = [question.replace("_____", option) for option in item["options"]]
            self.assertEqual(filled.count(item["answer"]), 1)
            positions.append(filled.index(item["answer"]))
        self.assertEqual(positions, [0, 1, 2, 0, 1, 2, 0, 1])

    def test_manifest_selects_published_id_not_draft(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text())
        self.assertEqual(revisions[SLUG]["wp_post_id"], 7937)
        self.assertEqual(revisions[SLUG]["wp_slug"], SLUG)


if __name__ == "__main__":
    unittest.main()
