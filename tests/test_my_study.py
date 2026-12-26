"""My Study title, storage and layout regressions."""
import csv
import json
from pathlib import Path
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class MyStudyTests(unittest.TestCase):
    def test_current_titles_and_legacy_fallback_are_plain_text(self):
        script = r"""
const vm=require('vm'),fs=require('fs'),assert=require('node:assert/strict');
function element(tag='div'){
  return {tag,children:[],textContent:'',hidden:true,
    append(...nodes){this.children.push(...nodes);},
    replaceChildren(){this.children=[];},setAttribute(){},addEventListener(){}};
}
const lists={saved:element('ul'),completed:element('ul'),recent:element('ul')};
const counts={saved:element(),completed:element()};
const status=element(),linkStatus=element(),clear=element('button');
const study={querySelector(s){
  if(s==='[data-sn-study-status]')return status;
  if(s==='[data-sn-study-link-status]')return linkStatus;
  if(s==='[data-sn-clear-study]')return clear;
  const match=s.match(/data-sn-(list|count)="([^"]+)"/);
  return match?(match[1]==='list'?lists:counts)[match[2]]:null;
}};
const history={lessons:{
 '1':{title:'old title',url:'/old',saved:true,visited:30},
 '2':{title:'Old &#8211; title &amp; notes',url:'/missing',visited:20},
}};
const directory={lessons:{'1':{title:'New – title',url:'https://example.test/current'}},fetchedAt:Date.now()};
const document={querySelector:s=>s==='[data-sn-study]'?study:null,
  querySelectorAll:()=>[],createElement:element,addEventListener(){}};
vm.runInNewContext(fs.readFileSync('assets/js/engagement.js','utf8'),{
  document,window:{addEventListener(){}},Date,URL,
  location:{href:'https://example.test/',origin:'https://example.test'},
  localStorage:{getItem:()=>JSON.stringify(history),setItem(){throw Error('History modified');}},
  sessionStorage:{getItem:()=>JSON.stringify(directory)}
});
assert.equal(lists.saved.children[0].children[0].textContent,'New – title');
assert.equal(lists.saved.children[0].children[0].href,'https://example.test/current');
assert.equal(lists.recent.children[1].children[0].textContent,'Old – title & notes');
assert.equal(lists.recent.children[1].children[0].tag,'span');
assert.equal(lists.recent.children[1].children[1].textContent,'Unavailable');
assert.equal(counts.saved.textContent,'(1)');
assert.equal(lists.completed.children[0].className,'sn-study-empty');
"""
        subprocess.run(["node", "-e", script], cwd=ROOT, check=True, capture_output=True, text=True)

    def test_public_payloads_and_responsive_dashboard(self):
        php = (ROOT / "inc/study-account.php").read_text(encoding="utf-8")
        self.assertIn("html_entity_decode(wp_strip_all_tags(get_the_title($post))", php)
        self.assertIn("'title'=>sn_study_plain_title($post)", php)
        self.assertIn("'title'=>sn_study_plain_title($id)", php)
        self.assertIn("$version='v3:", php)
        markup = (ROOT / "page-study-tools.php").read_text(encoding="utf-8")
        css = (ROOT / "assets/css/engagement.css").read_text(encoding="utf-8")
        self.assertEqual(markup.count('class="sn-study-card'), 3)
        self.assertIn("grid-template-columns:repeat(2,minmax(0,1fr))", css)
        self.assertIn(".sn-study-grid{grid-template-columns:minmax(0,1fr)", css)

    def test_reviewed_titles_match_roadmaps_and_are_guarded(self):
        rows = json.loads((ROOT / "scripts/spanishnova_upload/study_title_revisions.json").read_text(encoding="utf-8"))
        self.assertEqual(len(rows), 10)
        normalized = {r["post_id"]: r for r in json.loads((ROOT / "scripts/spanishnova_upload/title_normalization.json").read_text(encoding="utf-8"))}
        for record in rows:
            if record["wp_post_id"] is None:
                continue
            path = ROOT / "docs/content-system/roadmaps" / (record["cpt"] + "-roadmap.csv")
            with path.open(encoding="utf-8-sig", newline="") as handle:
                matches = [r for r in csv.DictReader(handle) if r.get("wp_post_id") == str(record["wp_post_id"])]
            self.assertEqual(len(matches), 1)
            self.assertEqual(matches[0]["wp_slug"], record["wp_slug"])
            newer = normalized.get(record["wp_post_id"])
            expected = newer["proposed_title"] if newer and newer["slug"] == record["wp_slug"] else record["title"]
            self.assertEqual(matches[0].get("public_title", matches[0].get("title")), expected)
        php = (ROOT / "scripts/spanishnova_upload/local_upload.php").read_text(encoding="utf-8")
        section = php.split("/* Title-only review", 1)[1].split("/* Explicit publication", 1)[0]
        self.assertIn("sn_backup($post", section)
        self.assertIn("['ID'=>$id, 'post_title'=>$new_title]", section)
        self.assertIn("$saved->post_content !== $post->post_content", section)
        self.assertIn("Current title differs from reviewed title; left unchanged.", section)


if __name__ == "__main__":
    unittest.main()
