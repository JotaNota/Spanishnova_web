"""Checks for the A1 countries and nationalities editorial revision."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
NAME = "countries-and-nationalities"


class CountriesNationalitiesTests(unittest.TestCase):
    def test_source_and_html_have_only_requested_sections(self):
        html = (ROOT / f"docs/content-system/generated/html/vocabulary/{NAME}.html").read_text(encoding="utf-8")
        md = (ROOT / f"docs/content-system/generated/markdown/vocabulary/{NAME}.md").read_text(encoding="utf-8")
        self.assertEqual(html.count('class="sn-vocab-country-list"'), 6)
        self.assertEqual(html.count("<hr>"), 1)
        self.assertEqual(len(re.findall(r"<li>[^<]*<strong>[^<]+</strong>[^\n]*\n\s*<ul><li>", html)), 38)
        for content in (html, md):
            self.assertLess(content.index("Yo soy de Canadá"), content.index("Estados Unidos"))
            self.assertIn("Yo soy canadiense", content)
            for omitted in ("Preguntas – Questions", "Escenas", "Translate into Spanish.", "mexicanos / mexicanas",
                            "Caribe", "Mi padre", "Mi madre", "¿De dónde son tus padres?", "Vivo en Argentina, pero soy de Colombia."):
                self.assertNotIn(omitted, content)
        self.assertEqual(html.count("<details>"), 30)

    def test_revision_is_scoped_to_existing_post(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text())
        revision = revisions[NAME]
        self.assertEqual((revision["wp_post_id"], revision["wp_slug"], revision["cpt"]), (8801, "nationalities", "vocabulary"))
        self.assertRegex(revision["previous_sha256"], r"^[a-f0-9]{64}$")
        self.assertTrue((ROOT / revision["html"]).is_file())


if __name__ == "__main__":
    unittest.main()
