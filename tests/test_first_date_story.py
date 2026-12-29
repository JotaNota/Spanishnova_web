"""La primera cita de Carlos: a new conversation filed under Daily Life."""
import json
import re
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
REVISION = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))["la-primera-cita-de-carlos"]
HTML = (ROOT / REVISION["html"]).read_text(encoding="utf-8")

STUBS = r"""<?php
$posts=[]; $terms=[];
function get_term_by($f,$slug,$tax){return in_array("$tax:$slug",['level_tax:starter','topic_tax:daily-life'],true)?(object)['term_id'=>crc32($slug)%99]:false;}
function post_type_exists($t){return true;} function current_user_can($c){return true;} function get_current_user_id(){return 1;}
function wp_slash($v){return $v;} function is_wp_error($v){return false;}
function wp_insert_post($p,$e){global $posts;$posts[5]=(object)$p;return 5;}
function wp_update_post($p,$e){global $posts;foreach($p as $k=>$v)$posts[5]->$k=$v;return 5;}
function wp_set_object_terms($id,$t,$tax,$a){global $terms;$terms[$tax]=$t;return $t;}
function get_post($id){global $posts;return $posts[$id]??null;}
function wp_delete_post($id,$f){global $posts;unset($posts[$id]);}
require $argv[1]; $r=json_decode(stream_get_contents(STDIN),true);
try{$id=sn_create_lesson($r);echo json_encode([$id,$posts[5]->post_status,array_keys($terms)]);}catch(Throwable $e){echo json_encode(['error',$e->getMessage(),count($posts)]);}
"""


class FirstDateStory(unittest.TestCase):
    def create(self, **changes):
        payload = {**REVISION, "content": HTML, "create": {**REVISION["create"], **changes}}
        script = ROOT / "scripts/spanishnova_upload/create_lesson.php"
        result = subprocess.run(["php", "-r", STUBS[5:].replace("$argv[1]", json.dumps(str(script)))],
                                input=json.dumps(payload).encode(), capture_output=True)
        return json.loads(result.stdout)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_created_in_daily_life(self):
        self.assertEqual(self.create(), [5, "publish", ["level_tax", "topic_tax"]])

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_unknown_topic_creates_nothing(self):
        answer = self.create(topic_term="missing")
        self.assertEqual((answer[0], answer[2]), ("error", 0))

    def test_story(self):
        dialogue = HTML.split('id="conversacion"')[1].split("</section>")[0]
        lines = re.findall(r"<p>(.*?)</p>", dialogue)
        self.assertEqual(len([l for l in lines if l.startswith("<strong>")]), 15)
        self.assertEqual(len([l for l in lines if not l.startswith("<strong>")]), 2)
        self.assertTrue(all(l.endswith("</em>") for l in lines))
        self.assertIn("sn-chat-silent", HTML)


if __name__ == "__main__":
    unittest.main()
