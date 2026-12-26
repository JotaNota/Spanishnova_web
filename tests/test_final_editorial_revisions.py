import json
import re
import sys
import unittest
from pathlib import Path
ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
from spanishnova_render.vocabulary import render_html, render_markdown, validate_vocabulary_data
GEN = ROOT / "docs/content-system/generated"

class EditorialRevisions(unittest.TestCase):
    def test_feelings_source_and_render(self):
        data = json.loads((GEN / "json/vocabulary/feelings.json").read_text(encoding="utf-8"))
        validate_vocabulary_data(data)
        words = [item["spanish"] for group in data["vocabulary"] for item in group["items"]]
        self.assertEqual(len(words), 17)
        forbidden = r"\b(?:hambre|sed|sueño|frío|calor|miedo|tener|tengo|tienes|tiene|tenemos|tienen)\b"
        selection, translation = data["exercises"]["select"], data["exercises"]["translate"]
        self.assertEqual((len(selection), len(translation)), (9, 8))
        for index, item in enumerate(selection):
            self.assertEqual(len(set(item["options"])), 3)
            self.assertEqual(item["options"].index(item["answer"]), index % 3)
            for option in item["options"]:
                self.assertRegex(option, r"(?i)\b(?:estoy|estás|está|estamos|están)\b")
        for item in translation:
            self.assertRegex(item["answer"], r"(?i)\b(?:estoy|estás|está|estamos|están)\b")
        html = (GEN / "html/vocabulary/feelings.html").read_text(encoding="utf-8")
        self.assertEqual(html, render_html({}, data))
        self.assertEqual(html.count("<details>"), 17)
        self.assertEqual(html.count('class="sn-vocab-grid-list"'), 2)
        self.assertNotRegex(html, forbidden)
        self.assertIn("Translate into Spanish", html)
        self.assertEqual((GEN / "markdown/vocabulary/feelings.md").read_text(encoding="utf-8"), render_markdown({}, data))
        self.assertNotIn("est?", html)
        self.assertNotIn("�", html)

    def test_a1_feelings_follow_estar(self):
        import csv
        with (ROOT / "docs/content-system/route-plan/route-inventory.csv").open(encoding="utf-8", newline="") as source:
            rows = list(csv.DictReader(source))
        slugs = [row["Slug"] for row in rows if row["Nivel"] == "A1 · Starter"]
        index = slugs.index("places")
        self.assertEqual(slugs[index:index+3], ["places", "estar-presente", "feelings"])

    def test_places_exercises_stay_lexical(self):
        html = (GEN / "html/vocabulary/places.html").read_text(encoding="utf-8")
        vocabulary, exercises = html.split('id="ejercicios">')
        answers = re.findall(r'<p>→ (.*?)</p>', exercises)
        self.assertEqual(len(answers), 10)
        for answer in answers:
            self.assertIn("<strong>" + answer + "</strong>", vocabulary)
        self.assertNotRegex(exercises, r"\b(estoy|estás|está|estamos|están|estar)\b")

    def test_guarded_manifest(self):
        manifest = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        for slug, post_id in (("feelings", 8810), ("places", 8805)):
            entry = manifest[slug]
            self.assertEqual((entry["wp_slug"], entry["wp_post_id"], entry["cpt"]), (slug, post_id, "vocabulary"))
            self.assertRegex(entry["previous_sha256"], "^[0-9a-f]{64}$")
            self.assertTrue((ROOT / entry["html"]).is_file())

if __name__ == "__main__":
    unittest.main()
