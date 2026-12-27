"""Regression checks for the homepage and canonical public lesson titles."""
from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]


class HomeAndRoadmapTests(unittest.TestCase):
    def test_roadmap_uses_published_title_with_planned_fallback(self):
        roadmap = (ROOT / "taxonomy-level_tax.php").read_text(encoding="utf-8")
        self.assertIn("'title' => $post ? get_the_title($post) : $entry['title']", roadmap)
        self.assertIn("'url' => $post ? get_permalink($post) : ''", roadmap)
        navigation = (ROOT / "inc/lesson-navigation.php").read_text(encoding="utf-8")
        self.assertIn("get_the_title($route['next'])", navigation)
        self.assertIn("get_the_title($route['previous'])", navigation)
        catalog = (ROOT / "template-parts/catalog.php").read_text(encoding="utf-8")
        self.assertIn("get_the_title($lesson)", catalog)

    def test_carousel_copy_is_left_aligned_without_fixed_height(self):
        css = (ROOT / "assets/css/home.css").read_text(encoding="utf-8")
        self.assertRegex(css, r"\.sn-home > h1\{[^}]*margin:0 0 24px")
        stable = css.split("/* Keep a stable carousel size, without forcing a fixed-height copy panel. */", 1)[1]
        self.assertRegex(stable, r"\.sn-home \.sn-home-feature-slide,\.sn-home \.sn-home-feature-slide\[hidden\]\{[^}]*height:auto")
        self.assertRegex(stable, r"\.sn-home \.sn-home-feature-copy\{[^}]*justify-content:center;align-items:flex-start;text-align:left")
        self.assertRegex(stable, r"\.sn-home \.sn-home-feature-copy \.sn-home-feature-link\{[^}]*margin-top:0")
        self.assertNotIn("--feature-height:340px", css)
        self.assertIn("grid-template-rows:var(--feature-media-height) 1fr", stable)


if __name__ == "__main__":
    unittest.main()
