"""Ordering food: structure needed by the chat format of conversation lessons."""
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class ConversationLesson(unittest.TestCase):
    def setUp(self):
        self.html = (ROOT / "docs/content-system/generated/html/conversations/ordering-food.html").read_text(encoding="utf-8")

    def test_sections_in_order(self):
        self.assertEqual(re.findall(r'<section[^>]* id="([^"]+)"', self.html), [
            "vocabulario", "frases-utiles", "conversacion", "practica", "situacion", "para-conversar"])

    def test_every_line_has_speaker_and_translation(self):
        dialogue = self.html.split('id="conversacion"')[1].split("</section>")[0]
        lines = re.findall(r"<p>(.*?)</p>", dialogue)
        self.assertEqual(len(lines), 16)
        for line in lines:
            self.assertRegex(line, r"^<strong>[^<]+:</strong> .+ <em>.+</em>$")

    def test_no_empty_items_and_even_exercises(self):
        self.assertNotRegex(self.html, r"<li>\s*</li>")
        self.assertEqual(self.html.count("<details>"), 8)

    def test_theme_loads_the_chat(self):
        enqueue = (ROOT / "inc/enqueue.php").read_text(encoding="utf-8")
        self.assertIn("is_singular('conversations')", enqueue)
        self.assertIn("conversation-lesson.js", enqueue)


if __name__ == "__main__":
    unittest.main()
