"""Possessive adjectives and its practice: taught verbs, three exercise types, one possible option."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class PossessivesPracticeTests(unittest.TestCase):
    def setUp(self):
        manifest = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        self.grammar, self.practice = [(ROOT / manifest[slug]["html"]).read_text(encoding="utf-8")
                                       for slug in ("adjetivos-posesivos", "demonstratives-possessives")]

    def test_grammar_uses_ser_for_class_times(self):
        self.assertNotRegex(self.grammar, r"empiezan?")
        self.assertEqual(self.grammar.count("en la noche"), 4)
        self.assertEqual(self.grammar.count("<details"), self.grammar.count("</details>"))

    def test_practice_has_three_exercise_types(self):
        blocks = self.practice.split("<h3>")[1:]
        self.assertEqual([(b.split(" –")[0], b.count("<details>")) for b in blocks],
                         [("Elegir", 8), ("Completar", 8), ("Traducir", 12)])
        for prompt, options, answer in re.findall(r"<li><p>([^<]*)</p><ol type=\"a\">(.*?)</ol>.*?<p>(.*?)</p></details>", blocks[0]):
            filled = [prompt.replace("___", option) for option in re.findall(r"<li>(.*?)</li>", options)]
            self.assertEqual((len(filled), filled.count(answer)), (3, 1), prompt)


if __name__ == "__main__":
    unittest.main()
