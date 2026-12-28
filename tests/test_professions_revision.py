"""Professions follows SER and precedes ESTAR, TENER, possessives and family."""
import re
import unittest
from pathlib import Path

CONTENT = Path(__file__).resolve().parents[1] / "docs/content-system/generated"


class ProfessionsRevisionTests(unittest.TestCase):
    def test_nothing_taught_later(self):
        for path in (CONTENT / "html/vocabulary/professions.html", CONTENT / "markdown/vocabulary/professions.md"):
            text = path.read_text(encoding="utf-8")
            self.assertIsNone(re.search(r"\b(mi|mis|está|están|trabaja|trabajan|dedicas)\b", text, re.I), path.name)

    def test_choices_have_three_options_and_a_listed_answer(self):
        html = (CONTENT / "html/vocabulary/professions.html").read_text(encoding="utf-8")
        self.assertIn('class="sn-vocab-grid-exercises"', html)
        choices = re.findall(r'<ol type="a">(.*?)</ol><details><summary>Respuesta</summary><p>(.*?)</p>', html)
        self.assertEqual(len(choices), 10)
        for options, answer in choices:
            forms = re.findall(r"<li>(.*?)</li>", options)
            self.assertEqual(len(set(forms)), 3)
            self.assertIn(answer, forms)


if __name__ == "__main__":
    unittest.main()
