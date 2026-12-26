"""The first three A1 grammar lessons teach noun phrases before SER."""
import csv
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CONTENT = ROOT / "docs/content-system"
SLUGS = ["nouns-definite-articles", "nouns-indefinite-articles", "adjectives-descriptions"]


class A1NounPhrases(unittest.TestCase):
    def test_route(self):
        with (CONTENT / "route-plan/route-inventory.csv").open(encoding="utf-8-sig", newline="") as file:
            rows = list(csv.DictReader(file))
        a1 = [r for r in rows if r["Nivel"] == "A1 · Starter" and r["Tipo"] == "Lección"]
        self.assertEqual([r["Slug"] for r in a1[:7]], [
            "a1-vocabulary-greetings-and-introductions", *SLUGS, "ser-presente", "professions", "nationalities"
        ])
        self.assertEqual(len({r["pk_route_item"] for r in rows}), len(rows))
        for slug in SLUGS:
            self.assertEqual(sum(r["Slug"] == slug for r in a1), 1)

    def test_lessons_and_revision_manifest(self):
        manifest = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        for slug, id in zip(SLUGS, (8621, 8623, 8625)):
            entry = manifest[slug]
            self.assertEqual((entry["cpt"], entry["wp_post_id"], entry["wp_slug"], entry["transform"]),
                             ("grammar", id, slug, "a1-noun-phrases"))
            html = (ROOT / entry["html"]).read_text(encoding="utf-8")
            source = (CONTENT / "generated/markdown/grammar" / (slug + ".md")).read_text(encoding="utf-8")
            self.assertNotRegex(re.sub(r"<[^>]+>", " ", html), r"(?i)(?<!-)\b(?:ser|soy|eres|es|somos|sois|son)\b")
            self.assertNotRegex(source, r"(?i)(?<!-)\b(?:ser|soy|eres|es|somos|sois|son)\b")
            self.assertEqual(html.count("<details>"), 18)
            self.assertIn("Translation", html)
            choices = re.findall(r'<ol type="a">(.*?)</ol><details><summary>Answer</summary><p>(.*?)</p>', html)
            self.assertEqual(len(choices), 8)
            for i, (options, answer) in enumerate(choices):
                forms = re.findall(r"<li>(.*?)</li>", options)
                self.assertEqual(len(set(forms)), 3)
                self.assertEqual(forms[i % 3], answer)

    def test_guarded_local_replacement(self):
        php = (ROOT / "scripts/spanishnova_upload/local_upload.php").read_text(encoding="utf-8")
        section = php.split("/* Explicit editorial revision", 1)[1].split("/* Apply the reviewed title inventory", 1)[0]
        self.assertIn("8621 => 'nouns-definite-articles'", section)
        self.assertIn("8623 => 'nouns-indefinite-articles'", section)
        self.assertIn("8625 => 'adjectives-descriptions'", section)
        self.assertIn("sn_backup($post", section)
        self.assertLess(section.index("sn_backup($post"), section.index("wp_update_post"))
        self.assertIn("$fresh->post_content !== $post->post_content", section)


if __name__ == "__main__":
    unittest.main()
