"""Ser and estar practice: English support beside the Spanish and level columns."""
import re
import unittest
from pathlib import Path

HTML = (Path(__file__).resolve().parents[1] / "docs/content-system/generated/html/practice"
        / "de-donde-es-como-es-donde-esta-a1.html").read_text(encoding="utf-8")


class SerEstarPracticeTests(unittest.TestCase):
    def test_every_block_has_an_even_number_of_questions(self):
        counts = [block.count('class="sv-exercise"') for block in HTML.split('class="sv-practice"')[1:]]
        self.assertEqual(counts, [6] * 6 + [10])

    def test_spanish_has_english_support(self):
        lines = re.findall(r'<p class="sv-profile-line">(.*?)</p>', HTML)
        questions = re.findall(r'<div class="sv-exercise"><p>(.*?)</p>', HTML)
        self.assertEqual((len(lines), len(questions)), (30, 46))
        for text in lines + questions:
            self.assertRegex(text, r" – <em>.+</em>$")

    def test_no_possessives_before_their_lesson(self):
        self.assertIsNone(re.search(r"\b(su|mi|tu)\b", HTML))


if __name__ == "__main__":
    unittest.main()
