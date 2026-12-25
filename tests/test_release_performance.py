"""Regression tests for catalog fragment requests and public index integration."""
import pathlib
import shutil
import subprocess
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[1]


class CatalogPerformanceTests(unittest.TestCase):
    @unittest.skipUnless(shutil.which("node"), "Node.js required")
    def test_fragment_cancellation_history_and_404_fallback(self):
        script = r"""
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const handlers = {};
const requests = [], historyCalls = [], assigned = [];
const base = 'https://example.test/grammar/';
const form = {
  action: base, classList:{add(){}}, replaceWith(){},
  querySelectorAll(){return []}, querySelector(){return {value:''}}
};
const results = {
  innerHTML:'initial', setAttribute(){}, focus(){}, scrollIntoView(){}
};
const heading = {textContent:'Grammar'};
const root = {
  querySelector(key){return {
    '[data-sn-catalog-form]':form,
    '[data-sn-catalog-results]':results,
    '[data-sn-catalog-heading]':heading
  }[key]},
  addEventListener(event, handler){handlers[event]=handler}
};
const location = {href:base, assign(url){assigned.push(String(url))}, reload(){}};
const fetch = (url, opts) => new Promise(resolve => {
  requests.push({url:String(url), signal:opts.signal, resolve});
});
const parser = class {
  parseFromString(html){return {querySelector(key){return {
    '[data-sn-catalog-results]':{innerHTML:html},
    '[data-sn-catalog-form]':form,
    '[data-sn-catalog-heading]':{textContent:'Filtered'}
  }[key]}}}
};
const context = {
  window:{fetch,DOMParser:parser,AbortController,addEventListener(){}},
  document:{querySelector(){return root},activeElement:{id:'sn-catalog-q'},dispatchEvent(){}},
  URL, fetch, DOMParser:parser, AbortController, Event:class {},
  FormData:class { *[Symbol.iterator](){yield ['sn_search','verbs']} },
  location, history:{pushState(a,b,url){historyCalls.push(String(url))},replaceState(a,b,url){historyCalls.push(String(url))}},
  clearTimeout, setTimeout,
};
vm.runInNewContext(fs.readFileSync(process.argv[1],'utf8'), context);
const clickPage = page => handlers.click({
  target:{closest(){return {href:base+'?sn_page='+page}}}, preventDefault(){}
});
const tick = () => new Promise(resolve => setImmediate(resolve));
(async()=>{
  clickPage(2); clickPage(3);
  assert.equal(requests.length,2);
  assert.equal(requests[0].signal.aborted,true);
  assert.equal(requests[1].signal.aborted,false);
  assert.equal(new URL(requests[1].url).searchParams.get('sn_fragment'),'catalog');
  requests[1].resolve({ok:true,text:async()=> 'page three'}); await tick();
  requests[0].resolve({ok:true,text:async()=> 'stale page two'}); await tick();
  assert.equal(results.innerHTML,'page three');
  assert.equal(heading.textContent,'Filtered');
  assert.deepEqual(historyCalls,[base+'?sn_page=3']);
  clickPage(99);
  requests[2].resolve({ok:false,status:404}); await tick();
  assert.deepEqual(assigned,[base+'?sn_page=99']);
  assert.equal(results.innerHTML,'page three');
})().catch(error => { console.error(error); process.exitCode=1; });
"""
        subprocess.run(
            ["node", "-e", script, str(ROOT / "assets/js/catalog.js")],
            check=True, capture_output=True, text=True,
        )

    def test_public_index_and_page_hydration_contract(self):
        catalog = (ROOT / "template-parts/catalog.php").read_text()
        navigation = (ROOT / "inc/lesson-navigation.php").read_text()
        menu = (ROOT / "header.php").read_text()
        roadmap = (ROOT / "taxonomy-level_tax.php").read_text()
        self.assertNotIn("new WP_Query", menu)
        self.assertIn("sn_public_term_ids", menu)
        self.assertIn("SELECT ID, post_type, post_name, post_title", navigation)
        for hook in ("clean_post_cache", "clean_term_cache", "set_object_terms", "deleted_term_relationships"):
            self.assertIn(f"add_action('{hook}'", navigation)
        self.assertIn("'numberposts'=>-1,'fields'=>'ids'", catalog)
        self.assertIn("array_slice($rows,($page-1)*12,12)", catalog)
        self.assertIn("'post__in'=>$page_ids", catalog)
        self.assertIn("$wp_query->set_404()", catalog)
        self.assertIn("status_header(404)", catalog)
        self.assertIn("if(!$fragment)get_footer()", catalog)
        self.assertIn("sn_public_lesson_rows()", roadmap)
        self.assertIn("'post__in' => array_values($level_ids)", roadmap)


if __name__ == "__main__":
    unittest.main()
