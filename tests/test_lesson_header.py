"""Keep the lesson header consistent across custom post types."""
from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]


class LessonHeaderTests(unittest.TestCase):
    def test_shared_header_and_level_separation(self):
        templates = ("grammar", "vocabulary", "practice", "readings", "conversations", "resource")
        for name in templates:
            source = (ROOT / f"single-{name}.php").read_text(encoding="utf-8")
            with self.subTest(name=name):
                self.assertEqual(source.count("spanishnova_render_lesson_header("), 1)
                self.assertNotIn('class="sn-breadcrumb"', source)
                self.assertNotIn('class="sn-breadcrumb-level"', source)
        helper = (ROOT / "inc/lesson-meta.php").read_text(encoding="utf-8").split("function spanishnova_render_lesson_header(", 1)[1]
        path, meta = helper.split("</nav>", 1)
        self.assertIn('class="sn-breadcrumb-list"', path)
        self.assertNotIn('class="sn-lesson-level"', path)
        self.assertIn('get_the_title($post_id)', meta)
        self.assertIn('class="sn-lesson-level"', meta)
        self.assertIn("'starter'=>'A1'", helper)
        self.assertIn("'proficiency'=>'C2'", helper)
        self.assertIn("if ($level_links || $duration)", meta)

    def test_header_has_one_divider_and_wraps_metadata(self):
        grammar = (ROOT / "single-grammar.php").read_text(encoding="utf-8")
        self.assertNotIn("sn-lesson-divider", grammar)
        self.assertIn("$breadcrumb_terms, $duration", grammar)
        css = (ROOT / "assets/css/engagement.css").read_text(encoding="utf-8")
        self.assertIn(".sn-breadcrumb-list{display:flex;flex-wrap:wrap", css)
        self.assertIn(".sn-lesson-meta{display:flex;align-items:center;flex-wrap:wrap", css)
        self.assertIn(".sn-single-page .sn-lesson-header .sn-post-title{margin:0;padding:0;border:0", css)


if __name__ == "__main__":
    unittest.main()
