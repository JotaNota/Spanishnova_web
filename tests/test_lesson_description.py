"""The home carousel describes each lesson with the lesson's own words."""
import json
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
STUBS = r"""define('ABSPATH', 1);
function wp_strip_all_tags($s) { return trim(strip_tags($s)); }
function strip_shortcodes($s) { return $s; }
function wp_trim_words($t, $n, $m) { $w = preg_split('/\s+/', trim($t)); return count($w) > $n ? implode(' ', array_slice($w, 0, $n)) . $m : implode(' ', $w); }
require $argv[1];
$post = json_decode($argv[2]);
echo spanishnova_lesson_description($post);"""


@unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
class LessonDescriptionTests(unittest.TestCase):
    def describe(self, content, excerpt=""):
        post = json.dumps({"post_content": content, "post_excerpt": excerpt})
        return subprocess.run(["php", "-r", STUBS, "--", str(ROOT / "inc/lesson-description.php"), post],
                              text=True, capture_output=True, check=True).stdout

    def test_room_practice_uses_its_opening_paragraph(self):
        html = (ROOT / "docs/content-system/generated/html/practice/que-hay-en-la-habitacion.html").read_text(encoding="utf-8")
        self.assertEqual(self.describe(html), "🔊 Listen and learn: tap the numbers in the picture to hear each word. "
                                              "Then use “hay” and “no hay” to describe the room.")

    def test_written_excerpt_wins_and_exercises_never_show(self):
        self.assertEqual(self.describe("<p>Opening words of the lesson.</p>", "Written by &amp; for people."), "Written by & for people.")
        self.assertEqual(self.describe("<h2>Practice</h2><p>There is a party tonight in town.</p>"), "")

    def test_overview_describes_lessons_without_an_opening(self):
        self.assertEqual(self.describe('<section id="overview"><h2>Overview</h2><p>Hay means there is or there are.</p></section>'),
                         "Hay means there is or there are.")

    def test_carousel_uses_it(self):
        self.assertIn("spanishnova_lesson_description($sn_post) ?:", (ROOT / "front-page.php").read_text(encoding="utf-8"))


if __name__ == "__main__":
    unittest.main()
