"""Clothes practice: content rules, and its creation in WordPress through the real importer block."""
import base64
import json
import re
import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
UPLOAD = ROOT / "scripts/spanishnova_upload"
STUBS = r"""<?php
define('ABSPATH', $argv[1] . '/');
$input = json_decode(file_get_contents($argv[2]), true);
$posts = $input['posts']; $thumbs = $input['thumbs']; $log = [];
function sn_result($v) { global $posts, $log, $thumbs; echo json_encode($v + ['posts' => $posts, 'log' => $log, 'thumbs' => $thumbs]); }
function sn_backup($p, $d) {} function clean_post_cache($i) {} function current_user_can(...$a) { return true; }
function get_current_user_id() { return 1; } function post_type_exists($t) { return true; }
function wp_slash($v) { return $v; } function is_wp_error($v) { return false; }
function get_post($id) { global $posts; return isset($posts[$id]) ? (object) $posts[$id] : null; }
function get_posts($q) { global $posts; return array_values(array_map(fn($p) => (object) $p, array_filter($posts,
    fn($p) => $p['post_type'] === $q['post_type'] && $p['post_name'] === $q['name']))); }
function get_term_by($f, $v, $t) { $ids = ['starter' => 4, 'beginner' => 5, 'prepositions' => 6]; return isset($ids[$v]) ? (object) ['term_id' => $ids[$v]] : false; }
function wp_upload_bits($n, $d, $b) { global $log; $log[] = $n . ':' . strlen($b); return ['file' => '/up/2026/12/' . $n, 'error' => false]; }
function wp_check_filetype($f) { return ['type' => 'image/jpeg']; } function wp_delete_file($f) {}
function wp_insert_attachment(...$a) { return 70; } function wp_delete_attachment($i, $f) { global $log; $log[] = 'undo image'; }
function wp_generate_attachment_metadata($i, $f) { return []; } function wp_update_attachment_metadata($i, $m) {} function update_post_meta(...$a) {}
function wp_get_attachment_url($i) { return 'http://local.test/wp-content/uploads/2026/12/ropa-numeros.jpg'; }
function wp_parse_url($u, $c) { return parse_url($u, $c); }
function wp_insert_post($f, $e) { global $posts; $posts[90] = ['ID' => 90] + $f; return 90; }
function wp_update_post($f, $e) { global $posts; $posts[$f['ID']] = $f + $posts[$f['ID']]; return $f['ID']; }
function wp_delete_post($i, $f) { global $posts, $log; unset($posts[$i]); $log[] = 'undo post'; }
function wp_set_object_terms($id, $t, $x, $a) { global $log, $input; if (!empty($input['fail'])) throw new RuntimeException('Stopped.'); $log[] = "$x:" . implode(',', $t); return $t; }
function set_post_thumbnail($p, $i) { global $thumbs; $thumbs[$p] = $i; } function get_post_thumbnail_id($p) { global $thumbs; return $thumbs[$p] ?? 0; }
"""


class ClothesPracticeTests(unittest.TestCase):
    def setUp(self):
        revisions = json.loads((UPLOAD / "editorial_revisions.json").read_text(encoding="utf-8"))
        self.revision = revisions["ropa-tener-ponerse"]
        self.html = (ROOT / self.revision["html"]).read_text(encoding="utf-8")

    def test_words_and_exercises(self):
        laundry = (ROOT / "docs/content-system/generated/html/practice/hay-lavanderia.html").read_text(encoding="utf-8")
        for html, total in ((self.html, 17), (laundry, 16)):
            with self.subTest(total=total):
                self.check_lesson(html, total)

    def check_lesson(self, html, total):
        words = re.findall(r'<li data-x="([\d.]+)" data-y="([\d.]+)"><strong>(?:El|La|Los|Las) .+?</strong> – The .+?</li>', html)
        self.assertEqual(len(words), total)
        blocks = html.split('<ol class="exercise-list">')[1:]
        self.assertEqual([block.split("</section>")[0].count("<details>") for block in blocks], [8, 8])
        for prompt, options, answer in re.findall(r'<li><p>([^<]*___[^<]*)</p><ol type="a">(.*?)</ol>.*?<p>(.*?)</p></details>', html):
            filled = [prompt.replace("___", option) for option in re.findall(r"<li>(.*?)</li>", options)]
            self.assertEqual((len(filled), filled.count(answer)), (3, 1), prompt)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_creates_once_then_revises_and_undoes_a_failure(self):
        source = (UPLOAD / "local_upload.php").read_text(encoding="utf-8")
        block = source[source.index("/* Explicit editorial revision of one"):]
        block = block[:block.index("\n}\n") + 3].replace("__DIR__", json.dumps(str(UPLOAD)))
        image = base64.b64encode((ROOT / self.revision["create"]["image"]).read_bytes()).decode()
        revision = {**self.revision, "base_slug": "ropa-tener-ponerse", "content": self.html,
                    "create": {**self.revision["create"], "image_data": image}}

        with tempfile.TemporaryDirectory() as folder:
            include = Path(folder, "wp-admin/includes")
            include.mkdir(parents=True)
            (include / "image.php").write_text("<?php")
            script, data = Path(folder, "run.php"), Path(folder, "in.json")
            script.write_text(STUBS + block, encoding="utf-8")

            def run(posts=None, thumbs=None, fail=False):
                data.write_text(json.dumps({"editorial_revision": revision, "backup_dir": folder, "fail": fail,
                                            "posts": posts or {}, "thumbs": thumbs or {}}), encoding="utf-8")
                result = subprocess.run(["php", str(script), folder, str(data)], text=True, capture_output=True)
                return json.loads(result.stdout or json.dumps({"stderr": result.stderr}))

            first = run()
            self.assertEqual(first.get("action"), "created", first)
            post = first["posts"]["90"]
            self.assertEqual((post["post_status"], post["post_name"], first["thumbs"]), ("publish", "ropa-tener-ponerse", {"90": 70}))
            self.assertIn('class="wp-image-70" src="/wp-content/uploads/2026/12/ropa-numeros.jpg"', post["post_content"])
            self.assertNotIn("{{", post["post_content"])
            self.assertIn("level_tax:5", first["log"])

            again = run(first["posts"], first["thumbs"])
            self.assertEqual((again.get("action"), again["log"]), ("already-correct", []))

            revisions = json.loads((UPLOAD / "editorial_revisions.json").read_text(encoding="utf-8"))
            clothes = dict(revision)
            revision.clear()
            revision.update(revisions["posesion-con-de"], base_slug="posesion-con-de",
                            content=(ROOT / revisions["posesion-con-de"]["html"]).read_text(encoding="utf-8"))
            grammar = run()
            self.assertEqual((grammar.get("action"), grammar["thumbs"], grammar["log"]),
                             ("created", [], ["level_tax:4", "grammar_tax:6"]))
            self.assertEqual(run(grammar["posts"]).get("action"), "already-correct")
            revision.clear()
            revision.update(clothes)

            failed = run(fail=True)
            self.assertEqual((failed.get("error"), failed["posts"]), ("Stopped.", []))
            self.assertEqual(failed["log"][-2:], ["undo post", "undo image"])


if __name__ == "__main__":
    unittest.main()
