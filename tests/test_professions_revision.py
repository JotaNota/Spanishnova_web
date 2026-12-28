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
            self.assertEqual(sum(form in answer.rstrip(".").split() for form in forms), 1)


    def test_only_one_option_agrees(self):
        """Work out gender and number from the sentence and check that a single option fits."""
        html = (CONTENT / "html/vocabulary/professions.html").read_text(encoding="utf-8")
        subjects = {"Ella": "fs", "La": "fs", "Él": "ms", "El": "ms", "Carlos": "ms", "Ellos": "mp",
                    "Ellas": "fp", "Las": "fp", "Nosotras": "fp", "Laura": "fp"}
        forms = {}
        for masculine, feminine in re.findall(r"<strong>el (\w+) / la (\w+)</strong>", html):
            for word, gender in ((masculine, "m"), (feminine, "f")):
                plural = word + ("s" if word[-1] in "aeiou" else "es")
                forms.setdefault(word, set()).add(gender + "s")
                forms.setdefault(plural, set()).add(gender + "p")
        items = re.findall(r'<li><p>([^<]*___[^<]*)</p><ol type="a">(.*?)</ol>.*?<p>(.*?)</p>', html)
        self.assertEqual(len(items), 10)
        for sentence, options, answer in items:
            wanted = subjects[sentence.split()[0]]
            fits = [o for o in re.findall(r"<li>(.*?)</li>", options) if wanted in forms[o]]
            self.assertEqual(len(fits), 1, sentence)
            self.assertEqual(sentence.replace("___", fits[0]), answer)


if __name__ == "__main__":
    unittest.main()
