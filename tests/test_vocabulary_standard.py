"""Every vocabulary lesson applied from the repository shares one visual and heading standard."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
REVISED = ["greetings-and-introductions", "colors", "professions", "countries-and-nationalities", "feelings",
           "classroom-objects", "furniture-and-household-objects", "numbers", "personal-belongings",
           "family"]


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

    def test_numbers_fit_in_a_grid_and_uno_is_shown_step_by_step(self):
        html = self.lessons["numbers"]
        numbers = [int(n) for n in re.findall(r"</strong> <span>(\d+)</span>", html)]
        self.assertEqual(numbers, [*range(30), *range(30, 101, 10), 31, 45, 68, 99])
        self.assertEqual(html.count('class="sn-number-grid"'), 2)
        self.assertIn("sn-number-grid", (ROOT / "assets/js/vocabulary-lesson.js").read_text(encoding="utf-8"))
        self.assertLess(html.index("Uno, dos, tres"), html.index("Un libro"))
        self.assertNotRegex(html, r"(?i)\b(tengo|tienes|tiene|hay|es|son)\b")

    def test_time_unit_only_uses_ser_and_teaches_parts_of_the_day(self):
        folder = ROOT / "docs/content-system/generated/html"
        months = (folder / "vocabulary/meses-y-dias-de-la-semana.html").read_text(encoding="utf-8")
        self.assertNotRegex(months, r"\b(voy|descanso|estoy|Estamos)\b")
        self.assertNotRegex(months, r"A1–A2|lowercase")
        self.assertIn('Months of the year</h2>\n<ul class="sn-vocab-two-columns">', months)
        self.assertIn("sn-vocab-two-columns", (ROOT / "assets/js/vocabulary-lesson.js").read_text(encoding="utf-8"))
        time = (folder / "grammar/time-and-dates.html").read_text(encoding="utf-8")
        self.assertIn("Partes del día – Parts of the day", time)
        self.assertNotRegex(time, r"<h2>Formas|Wrap Up")

    def test_short_translations_stay_beside_the_sentence(self):
        styles = (ROOT / "assets/css/singles.css").read_text(encoding="utf-8")
        rule = re.search(r"\.sn-grammar-page \.sn-post-content li em \{(.*?)\}", styles, re.S).group(1)
        self.assertIn("display: inline-block", rule)

    def test_personal_belongings_use_tener_and_no_untaught_verbs(self):
        html = self.lessons["personal-belongings"]
        pairs = re.findall(r"<li><strong>(.*?)</strong> – (.*?)</li>", html.split('id="common-phrases"')[0])
        self.assertEqual(len(pairs), 19)
        for spanish, english in pairs:
            self.assertRegex(spanish, r"^(El|La|Los|Las) ")
            self.assertRegex(english, r"^The ")
        self.assertNotRegex(html, r"(?i)\b(mío|usas|llevas|necesito|encuentro|auriculares|peine)\b")

    def test_family_follows_possession_and_keeps_out_sensitive_questions(self):
        html = self.lessons["family"]
        self.assertIn("La mamá de tu mamá es tu abuela.", html)
        self.assertIn("Answer hypothetically", html)
        self.assertNotRegex(html, r"Objetivo|Clasifica|Diálogos|¿Quién es tu madre|¿Quién es la pareja")


if __name__ == "__main__":
    unittest.main()
