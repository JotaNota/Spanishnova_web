"""Demonstratives: tables before rules, translations beside sentences, only taught Spanish."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
UNTAUGHT = r"(?i)\b(ordenador|enorme|conozco|necesito|entiendo|funciona|gustan|puedes|tiene|se ve|viaje|mi|tu|tuya)\b"


class DemonstrativesRevisionTests(unittest.TestCase):
    def setUp(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        self.html = (ROOT / revisions["demostrativos"]["html"]).read_text(encoding="utf-8")
        self.data = json.loads((ROOT / "docs/content-system/generated/json/grammar/demostrativos.json").read_text(encoding="utf-8"))

    def test_agreement_rule_follows_the_first_table(self):
        forms = self.html.split('id="formas"')[1]
        self.assertLess(forms.index("close to the speaker"), forms.index("<table"))
        self.assertLess(forms.index("</table>"), forms.index("agree with the noun"))
        self.assertLess(forms.index("agree with the noun"), forms.index("Lejos: ese"))

    def test_sentences_sit_beside_their_translation(self):
        sentences = self.html.split('id="oraciones"')[1].split("</section>")[0]
        self.assertEqual(sentences.count("<table"), 3)
        self.assertEqual(sentences.count('<td class="translation">'), 12)
        self.assertNotIn("<li>", sentences)

    def test_exercises_are_even_and_use_taught_words(self):
        counts = {group: len(items) for group, items in self.data["exercises"].items()}
        self.assertEqual(counts, {"select": 8, "complete": 6, "translate": 8})
        self.assertNotRegex(self.html, UNTAUGHT)
        self.assertNotIn("over there", self.html.split('id="ejercicios"')[1])
        for item in self.data["exercises"]["select"]:
            matches = [o for o in item["options"] if item["prompt"].replace("_____", o) == item["answer"]]
            self.assertEqual(len(matches), 1, item["prompt"])


if __name__ == "__main__":
    unittest.main()
