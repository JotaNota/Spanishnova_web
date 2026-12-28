"""Tappable picture vocabulary: markup, loading and the room's answer key."""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class PhotoWordsTests(unittest.TestCase):
    def setUp(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        self.revision = revisions["hay-habitacion"]
        self.html = (ROOT / self.revision["html"]).read_text(encoding="utf-8")

    def test_every_word_has_a_point_and_a_translation(self):
        words = re.findall(r'<li data-x="([\d.]+)" data-y="([\d.]+)"><strong>(?:El|La|Los|Las) .+?</strong> – The .+?</li>', self.html)
        self.assertEqual(len(words), 16)
        points = [(float(x), float(y) * 896 / 1200) for x, y in words]
        for index, (x, y) in enumerate(points):
            self.assertTrue(0 < x < 100 and 0 < y < 100)
            for other_x, other_y in points[index + 1:]:
                self.assertGreater(((x - other_x) ** 2 + (y - other_y) ** 2) ** 0.5, 7)

    def test_answers_match_the_picture(self):
        answers = re.findall(r'data-correct="(yes|no)">\s*<p>\d\. (.*?)</p>', self.html)
        self.assertEqual(dict((question, answer) for answer, question in answers), {
            "¿Hay una cama en la habitación?": "yes", "¿Hay dos televisiones?": "no", "¿Hay tres ventanas?": "no",
            "¿Hay una alfombra?": "yes", "¿Hay un espejo?": "no", "¿Hay dos cuadros?": "no"})

    def test_lesson_announces_its_audio(self):
        self.assertIn("🔊 <strong>Listen and learn:</strong>", self.html.split("<section")[0])
        self.assertEqual(self.revision["new_title"], self.revision["expected_title"] + " with audio")

    def test_assets_load_only_with_the_markup(self):
        enqueue = (ROOT / "inc/enqueue.php").read_text(encoding="utf-8")
        self.assertIn("'sn-photo-words') !== false", enqueue)
        for name in ("assets/js/photo-words.js", "assets/css/photo-words.css"):
            self.assertIn("/" + name, enqueue)
            self.assertTrue((ROOT / name).is_file())


if __name__ == "__main__":
    unittest.main()
