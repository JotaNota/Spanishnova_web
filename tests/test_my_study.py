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
const lists={saved:element('ul'),completed:element('ul')};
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
 '2':{title:'Old &#8211; title &amp; notes',url:'/missing',completed:true,visited:20},
}};
const directory={lessons:{'1':{title:'New – title',url:'https://example.test/current',type:'grammar'}},fetchedAt:Date.now()};
const document={querySelector:s=>s==='[data-sn-study]'?study:null,
  querySelectorAll:()=>[],createElement:element,addEventListener(){}};
vm.runInNewContext(fs.readFileSync('assets/js/engagement.js','utf8'),{
  document,window:{addEventListener(){}},Date,URL,
  location:{href:'https://example.test/',origin:'https://example.test'},
  localStorage:{getItem:()=>JSON.stringify(history),setItem(){throw Error('History modified');}},
  sessionStorage:{getItem:()=>JSON.stringify(directory)}
});
// list > group > [summary, ul] > li
const row=list=>list.children[0].children[1].children[0];
assert.equal(row(lists.saved).children[0].textContent,'New – title');
assert.equal(row(lists.saved).children[0].href,'https://example.test/current');
assert.equal(lists.saved.children[0].children[0].children[0].textContent,'Grammar');
assert.equal(row(lists.completed).children[0].textContent,'Old – title & notes');
assert.equal(row(lists.completed).children[0].tag,'span');
assert.equal(row(lists.completed).children[1].textContent,'Unavailable');
assert.equal(lists.completed.children[0].children[0].children[0].textContent,'Other');
assert.equal(counts.saved.textContent,'(1)');
assert.equal(counts.completed.textContent,'(1)');
"""
        subprocess.run(["node", "-e", script], cwd=ROOT, check=True, capture_output=True, text=True)


    def test_clear_history_preserves_progress(self):
        script = r"""
const vm=require('vm'),fs=require('fs'),assert=require('node:assert/strict');
function element(){
  return {children:[],handlers:{},textContent:'',hidden:true,
    append(...nodes){this.children.push(...nodes);},
    replaceChildren(){this.children=[];},
    setAttribute(){},addEventListener(name,callback){this.handlers[name]=callback;}};
}
const lists={saved:element(),completed:element()};
const counts={saved:element(),completed:element()};
const clearHistory=element(),status=element(),resume=element(),resumeLink=element();
resume.querySelector=()=>resumeLink;
const study={querySelector(s){
  if(s==='[data-sn-study-status]')return status;
  if(s==='[data-sn-clear-history]')return clearHistory;
  const match=s.match(/data-sn-(list|count)="([^"]+)"/);
  return match?(match[1]==='list'?lists:counts)[match[2]]:null;
}};
const original={lessons:{
 '1':{title:'Saved',url:'/one',saved:true,visited:30},
 '2':{title:'Completed',url:'/two',completed:true,visited:20},
 '3':{title:'Visit only',url:'/three',visited:40},
 '4':{title:'Both',url:'/four',saved:true,completed:true,visited:10}
}};
const directory={lessons:Object.fromEntries(Object.entries(original.lessons).map(([id,r])=>[id,{title:r.title,url:r.url}])),fetchedAt:Date.now()};
let state=JSON.stringify(original),confirm=false,fail=false;
const document={querySelector:s=>s==='[data-sn-study]'?study:s==='[data-sn-resume]'?resume:null,
  querySelectorAll:()=>[],createElement:element,addEventListener(){}};
vm.runInNewContext(fs.readFileSync('assets/js/engagement.js','utf8'),{
  document,window:{addEventListener(){},confirm:()=>confirm},Date,URL,
  location:{href:'https://example.test/',origin:'https://example.test'},
  localStorage:{getItem:()=>state,setItem(k,v){if(fail)throw Error('blocked');state=v;},removeItem(){state=null;}},
  sessionStorage:{getItem:()=>JSON.stringify(directory)}
});
(async()=>{
  assert.equal(resume.hidden,false);
  assert.equal(resumeLink.textContent,'Visit only →');
  assert.equal(clearHistory.disabled,false);
  await clearHistory.handlers.click();
  assert.equal(state,JSON.stringify(original));
  confirm=true;fail=true;
  await clearHistory.handlers.click();
  assert.equal(state,JSON.stringify(original));
  assert.equal(clearHistory.disabled,false);
  assert.match(status.textContent,/Unable/);
  fail=false;
  await clearHistory.handlers.click();
  const result=JSON.parse(state).lessons;
  assert.deepEqual(result,{'1':{title:'Saved',url:'/one',saved:true},
    '2':{title:'Completed',url:'/two',completed:true},
    '4':{title:'Both',url:'/four',saved:true,completed:true}});
  assert.equal(resume.hidden,true);
  assert.equal(clearHistory.disabled,true);
  assert.equal(counts.saved.textContent,'(2)');
  assert.equal(counts.completed.textContent,'(2)');
})().catch(e=>{console.error(e);process.exitCode=1;});
"""
        subprocess.run(["node", "-e", script], cwd=ROOT, check=True, capture_output=True, text=True)

    def test_public_payloads_and_responsive_dashboard(self):
        php = (ROOT / "inc/study-account.php").read_text(encoding="utf-8")
        self.assertIn("html_entity_decode(wp_strip_all_tags(get_the_title($post))", php)
        self.assertIn("'title'=>sn_study_plain_title($post)", php)
        self.assertIn("'title'=>sn_study_plain_title($id)", php)
        self.assertIn("$version='v4:", php)
        markup = (ROOT / "page-study-tools.php").read_text(encoding="utf-8")
        css = (ROOT / "assets/css/engagement.css").read_text(encoding="utf-8")
        self.assertEqual(markup.count('role="tabpanel"'), 3)
        self.assertNotIn('data-sn-list="recent"', markup)
        self.assertIn('data-sn-resume-link', markup)
        self.assertNotIn('data-sn-clear-history', markup)
        self.assertNotIn('wp_lostpassword_url', markup)
        self.assertNotIn('data-sn-clear-study', markup)
        self.assertIn(".sn-study-tabs{", css)

    def test_account_progress_uses_server_state_without_touching_guest_data(self):
        script = r"""
const vm=require('vm'),fs=require('fs'),assert=require('node:assert/strict');
function element(){return {children:[],handlers:{},textContent:'',hidden:true,
  append(...nodes){this.children.push(...nodes)},replaceChildren(){this.children=[]},
  setAttribute(){},addEventListener(n,f){this.handlers[n]=f}}}
const lists={saved:element(),completed:element()}, counts={saved:element(),completed:element()};
const status=element(),clear=element();
const study={querySelector(s){
  if(s==='[data-sn-study-status]')return status;
  if(s==='[data-sn-clear-history]')return clear;
  const m=s.match(/data-sn-(list|count)="([^"]+)"/);
  return m?(m[1]==='list'?lists:counts)[m[2]]:null;
}};
const state={lessons:{'7':{title:'Saved elsewhere',url:'/seven',saved:true,completed:true,visited:44}}};
const document={querySelector:s=>s==='[data-sn-study]'?study:null,querySelectorAll:()=>[],
  createElement:element,addEventListener(){}};
let calls=0;
vm.runInNewContext(fs.readFileSync('assets/js/engagement.js','utf8'),{
  document,window:{snStudyAccount:{initial:state,nonce:'test',endpoint:'/wp-admin/admin-ajax.php'},addEventListener(){},confirm:()=>true},
  Date,URL,URLSearchParams,location:{href:'https://example.test/',origin:'https://example.test'},
  localStorage:{getItem(){throw Error('Guest store read')},setItem(){throw Error('Guest store write')}},
  fetch:async(url,opts)=>{calls++;assert.equal(opts.body.get('kind'),'clear_history');assert.equal(opts.body.get('nonce'),'test');
    assert.equal(opts.credentials,'same-origin');return {ok:true,json:async()=>({success:true,data:{lessons:{'7':{...state.lessons['7'],visited:0}}}})}} 
});
(async()=>{
  assert.equal(counts.saved.textContent,'(1)');
  assert.equal(counts.completed.textContent,'(1)');
  await clear.handlers.click();
  assert.equal(calls,1);
  assert.equal(counts.saved.textContent,'(1)');
  assert.equal(counts.completed.textContent,'(1)');
})().catch(e=>{console.error(e);process.exitCode=1});
"""
        subprocess.run(["node", "-e", script], cwd=ROOT, check=True, capture_output=True, text=True)

    def test_study_accounts_use_wordpress_and_optional_google_provider(self):
        php = (ROOT / "inc/study-account.php").read_text(encoding="utf-8")
        markup = (ROOT / "page-study-tools.php").read_text(encoding="utf-8")
        self.assertIn("get_option('spanishnova_study_accounts_enabled', false)", php)
        self.assertIn("check_ajax_referer('sn_study_update','nonce',false)", php)
        self.assertIn("$uid=get_current_user_id()", php)
        self.assertIn("nocache_headers()", php)
        access = (ROOT / "inc/account-access.php").read_text(encoding="utf-8")
        self.assertIn("sn_account_url()", markup)
        self.assertIn("wp_logout_url(spanishnova_tool('my-study'))", markup)
        self.assertIn("shortcode_exists('nextend_social_login')", access)
        self.assertIn('nextend_social_login provider="google"', access)
        self.assertIn("wp_signon(", access)
        self.assertIn("'role' => 'subscriber'", access)
        self.assertRegex(access, r'name="terms" value="1" required>')
        self.assertRegex(access, r'name="newsletter" value="1" checked>')
        self.assertIn("if (spanishnova_form_value('terms') !== '1')", access)
        self.assertIn("spanishnova_newsletter_request($email, WEEK_IN_SECONDS)", access)
        profile = (ROOT / "inc/account-profile.php").read_text(encoding="utf-8")
        self.assertIn("'sn_profile_nonce'), 'sn_profile')", profile)
        self.assertIn("wp_check_password($current, $user->user_pass", profile)
        self.assertNotIn("$_POST['ID']", profile)
        emails = (ROOT / "inc/account-emails.php").read_text(encoding="utf-8")
        for hook in ("wp_new_user_notification_email", "retrieve_password_notification_email", "password_change_email"):
            self.assertIn("add_filter('%s'" % hook, emails)
        self.assertIn("Content-Type: text/html", emails)
        self.assertIn("$mailer->AltBody", emails)
        self.assertIn("wp_insert_user(", access)
        self.assertIn("if (!sn_study_registration_open()", access)
        for action in ("signin", "register"):
            self.assertIn("'sn_account_nonce'), 'sn_account_%s')" % action, access)
        header = (ROOT / "header.php").read_text(encoding="utf-8")
        self.assertIn("sn_study_accounts_enabled() && !is_user_logged_in()", header)
        self.assertIn("sn-donate-action", header)
        self.assertIn("wp_logout_url(", header)
        self.assertIn("sn_account_url()", header)
        self.assertIn(">Sign in</a>", header)
        self.assertNotIn(">Register</a>", header)
        self.assertNotIn("/contact/", header)
        self.assertIn("home_url('/contact/')", (ROOT / "footer.php").read_text(encoding="utf-8").split('class="footer-links"')[1].split("</div>")[0])

    def test_only_guests_are_invited_to_create_an_account_after_a_lesson(self):
        script = r"""
define('ABSPATH','/');[$open,$signed]=json_decode($argv[1]);$related=false;$post_id=1;
function sn_study_registration_open(){global $open;return $open;} function is_user_logged_in(){global $signed;return $signed;}
function sn_account_url($a){return '/?'.http_build_query(['sn_tool'=>'account']+$a);}
foreach(['get_permalink','get_the_title','home_url','admin_url'] as $f)eval("function $f(\$v=''){return '/'.\$v;}");
foreach(['esc_url','esc_attr','esc_html'] as $f)eval("function $f(\$v){return htmlspecialchars(\$v);}");
foreach(['post_password_required','sn_render_lesson_navigation','comments_template','wp_nonce_field'] as $f)eval("function $f(){}");
require 'template-parts/lesson-engagement.php';
"""
        for state, shown in (([True, False], True), ([True, True], False), ([False, False], False)):
            html = subprocess.run(["php", "-r", script, "--", json.dumps(state)], cwd=ROOT, check=True, capture_output=True, text=True, encoding="utf-8").stdout
            self.assertEqual("sn_tool=account&amp;view=create" in html, shown, state)
            self.assertEqual("/donations/" in html, not shown, state)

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
