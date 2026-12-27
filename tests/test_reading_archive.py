"""Readings library card regressions."""
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class ReadingArchiveTests(unittest.TestCase):
    def test_archive_card_is_scoped_and_uses_shared_catalog(self):
        catalog = (ROOT / "template-parts/catalog.php").read_text(encoding="utf-8")
        card = (ROOT / "template-parts/reading-card.php").read_text(encoding="utf-8")
        css = (ROOT / "assets/css/archives.css").read_text(encoding="utf-8")
        self.assertIn("$reading_archive=$fixed==='readings';", catalog)
        self.assertIn("if($reading_archive){include get_template_directory().'/template-parts/reading-card.php';continue;}", catalog)
        self.assertIn("'sn-reading-grid' : 'explore-results'", catalog)
        self.assertIn("data-sn-catalog-results", catalog)
        self.assertIn("array_slice($rows,($page-1)*12,12)", catalog)
        self.assertIn("get_the_post_thumbnail($reading_id, 'medium_large'", card)
        self.assertIn("<?php if ($reading_image) : ?>", card)
        self.assertLess(card.index('class="sn-reading-card-media"'), card.index('class="sn-reading-card-body"'))
        self.assertIn("height: clamp(120px, 13vw, 156px)", css)
        self.assertIn("object-fit: contain", css)
        self.assertIn("spanishnova_level_label($reading_level->slug)", card)
        self.assertIn("data-sn-lesson-id", card)
        self.assertIn("data-sn-completion hidden", card)
        self.assertIn(".sn-reading-library .sn-reading-grid", css)
        archive_css = css.split("/* Readings: editorial library", 1)[1]
        self.assertIn("grid-template-columns: repeat(3, minmax(0, 1fr))", archive_css)
        self.assertIn("align-items: stretch", archive_css)
        self.assertIn("grid-template-rows: auto minmax(0, 1fr)", archive_css)
        self.assertIn("grid-template-columns: repeat(2, minmax(0, 1fr))", archive_css)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI required")
    def test_card_renders_with_and_without_cover(self):
        script = r"""
define('ABSPATH', __DIR__);
function get_the_title($p){return 'A & B <test>';}
function get_permalink($p){return '/readings/test/';}
function get_the_terms($id,$tax){return $tax==='topic_tax' ? [(object)['name'=>'Culture']] : [(object)['slug'=>'intermediate','name'=>'Intermediate']];}
function is_wp_error($v){return false;}
function wp_list_pluck($terms,$key){return array_map(static function($term)use($key){return $term->$key;},$terms);}
function spanishnova_level_label($slug){return 'B1 · Intermediate';}
function spanishnova_get_card_excerpt($id){return 'Read the article.';}
function wp_trim_words($v,$n){return $v;}
function get_the_post_thumbnail($id,$size,$attrs){return $id===1 ? '<img class="sn-reading-card-image" src="/cover.jpg" alt="">' : '';}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return esc_html($v);}
function esc_url($v){return esc_html($v);}
$lesson=(object)['ID'=>1];
include 'template-parts/reading-card.php';
echo "\n---split---\n";
$lesson=(object)['ID'=>2];
include 'template-parts/reading-card.php';
"""
        result = subprocess.run(["php", "-r", script], cwd=ROOT, text=True, capture_output=True, check=True)
        cover, no_cover = result.stdout.split("---split---")
        self.assertIn("has-thumbnail", cover)
        self.assertIn("sn-reading-card-media", cover)
        self.assertNotIn("has-thumbnail", no_cover)
        self.assertNotIn("sn-reading-card-media", no_cover)
        for html, post_id in ((cover, 1), (no_cover, 2)):
            self.assertIn(f'data-sn-lesson-id="{post_id}"', html)
            self.assertIn("B1 · Intermediate", html)
            self.assertIn("Culture", html)
            self.assertIn("A &amp; B &lt;test&gt;", html)
            self.assertIn("data-sn-completion hidden", html)


if __name__ == "__main__":
    unittest.main()
