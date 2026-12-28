"""Hay: two meanings, expressions apart from sentences, numbered and even exercises."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class HayRevisionTests(unittest.TestCase):
    def setUp(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        self.html = (ROOT / revisions["hay"]["html"]).read_text(encoding="utf-8")

    def section(self, name):
        return self.html.split(f'id="{name}"')[1].split("</section>")[0]

    def test_overview_gives_both_meanings_only(self):
        text = re.sub(r"<[^>]+>", "", self.section("overview"))
        self.assertIn("Hay means there is or there are.", text)
        self.assertIn("No hay means there is not or there are not.", text)
        self.assertNotIn("Use hay", text)

    def test_set_expressions_are_apart_from_sentences(self):
        self.assertNotIn("No hay tiempo", self.section("oraciones"))
        self.assertIn("No hay tiempo", self.section("expresiones"))

    def test_exercises_are_numbered_even_and_use_taught_words(self):
        blocks = self.section("ejercicios").split('<ol class="exercise-list">')[1:]
        self.assertEqual([block.count("<details>") for block in blocks], [8, 6])
        self.assertIn("En esa calle hay un parque.", self.html)
        self.assertNotRegex(self.html, r"(?i)\b(cerca|domingos?|tres|dos|tu|nevera)\b")


if __name__ == "__main__":
    unittest.main()
