"""Offline release regressions. Run via python -m unittest discover -s tests."""
from pathlib import Path
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class ReleaseFunctionalTests(unittest.TestCase):
    def node(self, script):
        result = subprocess.run(["node", "-e", script], cwd=ROOT, capture_output=True, text=True)
        self.assertEqual(result.returncode, 0, result.stderr)

    def test_guest_resume_uses_verified_links_and_never_uploads_history(self):
        self.node(r"""
const vm = require('vm'), fs = require('fs'), assert = require('assert/strict');
const source = fs.readFileSync('assets/js/engagement.js', 'utf8');
async function scenario(mode) {
  const link = {href:'/my-study/', textContent:''};
  const resume = {hidden:true, querySelector:()=>link};
  const history = JSON.stringify({lessons:{
    '7':{url:'https://example.test/old',title:'Old title',visited:20,saved:true},
    '9':{url:'https://example.test/deleted',title:'Deleted',visited:30}
  }});
  const lessons = {'7':{url:'https://example.test/new',title:'Current title'}};
  const listeners={}, requests=[];
  let stored=mode==='cache'?JSON.stringify({fetchedAt:Date.now(),lessons}):null;
  const fetch=(url, opts)=>{
    requests.push([url, opts]);
    if(mode==='failure') return Promise.reject(Error('offline'));
    return Promise.resolve({ok:true,json:()=>Promise.resolve({lessons})});
  };
  const document={
    querySelector:s=>s==='[data-sn-resume]'?resume:null,
    querySelectorAll:()=>[], addEventListener:(name,fn)=>{listeners[name]=fn;}
  };
  const context={URL, Date, location:{href:'https://example.test/',origin:'https://example.test'},
    window:{addEventListener(){},fetch,snLessonDirectory:{endpoint:'https://example.test/wp-json/spanishnova/v1/lesson-directory'}},
    fetch,document,
    localStorage:{getItem:()=>history,setItem:()=>{throw Error('History should not be rewritten')}},
    sessionStorage:{getItem:()=>stored,setItem:(_,x)=>{stored=x;}}};
  vm.runInNewContext(source,context);
  if(mode!=='cache')assert.equal(resume.hidden,true);
  await new Promise(resolve=>setImmediate(resolve));
  if(mode==='failure') {assert.equal(resume.hidden,true);assert.equal(link.href,'/my-study/');}
  else {assert.equal(resume.hidden,false);assert.equal(link.href,'https://example.test/new');assert.equal(link.textContent,'Current title →');}
  assert.equal(requests.length,mode==='cache'?0:1);
  if(requests.length) {
    assert.equal(requests[0][0],'https://example.test/wp-json/spanishnova/v1/lesson-directory');
    assert.equal(requests[0][1].credentials,'omit');
    assert.equal(requests[0][1].referrerPolicy,'no-referrer');
    assert.equal(requests[0][1].body,undefined);
  }
}
(async()=>{await scenario('success');await scenario('failure');await scenario('cache');})().catch(err=>{console.error(err);process.exitCode=1});
""")

    def test_grammar_checks_unicode_without_accepting_missing_accents(self):
        self.node(r"""
const vm=require('vm'),fs=require('fs'),assert=require('assert/strict');
const listeners={}, attrs={};
const feedback={textContent:'',setAttribute(k,v){attrs[k]=v;}};
const input={value:'CANCIO\u0301N',getAttribute:()=> 'canción',
  closest:()=>({querySelector:()=>feedback}),setAttribute(k,v){attrs[k]=v;},removeAttribute(k){delete attrs[k];}};
const block={closest:()=>null,
  querySelector:s=>({addEventListener:(_,f)=>{listeners[s]=f;}}),
  querySelectorAll:s=>s==='[data-feedback]'?[feedback]:[input]};
const document={querySelectorAll:s=>s==='[data-grammar-checkable]'?[block]:[]};
vm.runInNewContext(fs.readFileSync('assets/js/grammar-lesson.js','utf8'),{document});
listeners['[data-grammar-check]']();
assert.equal(feedback.textContent,'Correct!');
assert.equal(attrs.role,'status');
assert.equal(attrs['aria-invalid'],'false');
input.value='cancion';
listeners['[data-grammar-check]']();
assert.equal(feedback.textContent,'Try again.');
assert.equal(attrs['aria-invalid'],'true');
listeners['[data-grammar-reset]']();
assert.equal(input.value,'');assert.equal(feedback.textContent,'');assert.equal(attrs['aria-invalid'],undefined);
""")

    def test_contact_fallback_and_account_sync_default(self):
        footer = (ROOT / "footer.php").read_text()
        page = (ROOT / "page-study-tools.php").read_text()
        account = (ROOT / "inc/study-account.php").read_text()
        self.assertIn('<a class="sn-contact-toggle" href=', footer)
        self.assertIn('method="post" action=', footer)
        self.assertNotIn("wp_login_url", page)
        self.assertNotIn("wp_registration_url", page)
        self.assertIn("defined('SPANISHNOVA_STUDY_ACCOUNTS')", account)
        self.assertIn("sn_study_accounts_enabled()&&is_user_logged_in()", account)
        self.assertIn("if(!sn_study_accounts_enabled())wp_send_json_error", account)
        self.assertIn("'post_status'=>'publish'", account)
        self.assertIn("'has_password'=>false", account)
        self.assertIn("'methods'=>WP_REST_Server::READABLE", account)


if __name__ == "__main__":
    unittest.main()
