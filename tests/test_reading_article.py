"""Scoped editorial layout for single Readings posts."""
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class ReadingArticleTests(unittest.TestCase):
    def test_only_readings_load_the_article_assets(self):
        template = (ROOT / "single-readings.php").read_text(encoding="utf-8")
        enqueue = (ROOT / "inc/enqueue.php").read_text(encoding="utf-8")
        css = (ROOT / "assets/css/reading-article.css").read_text(encoding="utf-8")
        self.assertIn('<article class="sn-post-content sn-reading-article">', template)
        self.assertIn("the_content()", template)
        self.assertIn("spanishnova_render_lesson_engagement()", template)
        self.assertIn("if (is_singular('readings'))", enqueue)
        self.assertIn("sn-reading-note-heading", css)
        self.assertIn("section#vocabulario", css)
        self.assertIn("font: 19px/1.78", css)
        self.assertIn("grid-template-columns: minmax(0, 1fr)", css)

    @unittest.skipUnless(shutil.which("node"), "Node.js required")
    def test_legacy_vocabulary_and_summary_without_reordering_content(self):
        script = r"""
const vm = require('vm'), fs = require('fs'), assert = require('node:assert/strict');
function element(text, tag) {
  const classes = [];
  return {textContent:text, classes, classList:{add(...names){classes.push(...names)}}, matches(s){return s==='ul,ol' && (tag==='ul'||tag==='ol')}, closest(){return null}};
}
function pair(title, tag='ul') {
  const heading=element(title,'h2'), list=element('existing list',tag);
  heading.nextElementSibling=list;
  return [heading,list];
}
const [v,vl]=pair('Vocabulario clave'), [s,sl]=pair('Ideas clave');
const [g,gl]=pair('Vocabulario'); g.closest=()=>({id:'vocabulario'});
const [other,ol]=pair('Una pregunta importante');
const [notList,nl]=pair('Vocabulario clave','p');
const article={querySelectorAll(){return [v,s,g,other,notList]}};
const document={querySelector(){return article}};
vm.runInNewContext(fs.readFileSync('assets/js/reading-article.js','utf8'),{document});
assert.deepEqual(v.classes,['sn-reading-note-heading','sn-reading-glossary-heading']);
assert.deepEqual(vl.classes,['sn-reading-note-list','sn-reading-glossary-list']);
assert.deepEqual(s.classes,['sn-reading-note-heading','sn-reading-summary-heading']);
assert.deepEqual(sl.classes,['sn-reading-note-list','sn-reading-summary-list']);
for(const x of [g,gl,other,ol,notList,nl]) assert.equal(x.classes.length,0);
assert.equal(v.nextElementSibling,vl);
assert.equal(vl.textContent,'existing list');
"""
        subprocess.run(["node", "-e", script], cwd=ROOT, check=True, capture_output=True, text=True)


if __name__ == "__main__":
    unittest.main()
