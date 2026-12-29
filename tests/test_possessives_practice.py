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

    def test_possession_with_de_uses_lists_and_marked_notes(self):
        html = (ROOT / "docs/content-system/generated/html/grammar/posesion-con-de.html").read_text(encoding="utf-8")
        sections = {part.split('"')[0]: part for part in html.split('<section id="')[1:]}
        for name in ("overview", "oraciones"):
            self.assertNotIn("<table", sections[name])
            self.assertIn('<ul class="sentence-list">', sections[name])
        self.assertNotIn("Objeto + de + persona", html)
        self.assertEqual(html.count('<p class="sn-note">'), 3)
        self.assertIn(".sn-note", (ROOT / "assets/css/singles.css").read_text(encoding="utf-8"))

    def test_notes_script_runs_after_the_vocabulary_tables(self):
        enqueue = (ROOT / "inc/enqueue.php").read_text(encoding="utf-8")
        self.assertLess(enqueue.index("vocabulary-lesson.js"), enqueue.index("lesson-notes.js"))


if __name__ == "__main__":
    unittest.main()
