"""Every vocabulary lesson applied from the repository shares one visual and heading standard."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
REVISED = ["greetings-and-introductions", "colors", "professions", "countries-and-nationalities", "feelings",
           "classroom-objects", "furniture-and-household-objects"]


class VocabularyStandardTests(unittest.TestCase):
    def setUp(self):
        manifest = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        self.lessons = {slug: (ROOT / manifest[slug]["html"]).read_text(encoding="utf-8") for slug in REVISED}

    def test_no_lesson_specific_word_design(self):
        for slug, html in self.lessons.items():
            for old in ("sn-vocab-grid-list", "sv-table", "&#8594;"):
                self.assertNotIn(old, html, slug)

    def test_headings_are_bilingual(self):
        for slug, html in self.lessons.items():
            for heading in re.findall(r"<h[23][^>]*>(.*?)</h", html):
                if heading not in ("Asia", "Plural"):
                    self.assertIn(" – ", heading, slug)

    def test_exercise_blocks_are_even(self):
        for slug, html in self.lessons.items():
            for block in re.split(r"<h3", html)[1:]:
                self.assertEqual(block.count("<details>") % 2, 0, slug)

    def test_classroom_objects_use_articles_and_taught_grammar(self):
        html = self.lessons["classroom-objects"]
        words = html.split('id="common-phrases"')[0]
        pairs = re.findall(r"<li><strong>(.*?)</strong> – (.*?)</li>", words)
        self.assertEqual(len(pairs), 22)
        for spanish, english in pairs:
            self.assertRegex(spanish, r"^(El|La|Los|Las) ")
            self.assertRegex(english, r"^The ")
        self.assertNotRegex(html, r"(?i)\b(abre|escribe|necesito|uso|usas|tienes)\b")

    def test_furniture_practises_hay_and_estar_without_tener(self):
        html = self.lessons["furniture-and-household-objects"]
        pairs = re.findall(r"<li><strong>(.*?)</strong> – (.*?)</li>", html.split('id="common-phrases"')[0])
        self.assertEqual(len(pairs), 21)
        for spanish, english in pairs:
            self.assertRegex(spanish, r"^(El|La) ")
            self.assertRegex(english, r"^The ")
        self.assertNotRegex(html, r"(?i)\b(tengo|tienes|tiene|tener)\b")
        self.assertIn("¿Qué muebles hay en la sala?", html)


if __name__ == "__main__":
    unittest.main()
