"""Classes content, class inquiries and safe page-alias behavior."""
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlparse, parse_qs
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.hrefs = []
        self.booking_links = []
        self.ids = []
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if "id" in attrs:
            self.ids.append(attrs["id"])
        if tag == "a" and "href" in attrs:
            self.hrefs.append(attrs["href"])
            if "data-book-plan" in attrs:
                self.booking_links.append((attrs["data-book-plan"], attrs["href"]))

class ClassesPageTests(unittest.TestCase):
    def test_content_and_inquiry_links(self):
        html = (ROOT / "content/wordpress-pages/classes.html").read_text()
        parser = Links()
        parser.feed(html)
        self.assertEqual(len(parser.ids), len(set(parser.ids)))
        self.assertEqual(parser.booking_links, [
            ("single", "#sn-booking"),
            ("monthly-2", "#sn-booking"),
            ("monthly-4", "#sn-booking"),
            ("quarterly-2", "#sn-booking"),
            ("quarterly-4", "#sn-booking"),
            ("promotion", "#sn-booking"),
        ])
        other_links = [url for url in parser.hrefs if url != "#sn-booking"]
        self.assertEqual(len(other_links), 1)
        self.assertEqual(urlparse(other_links[0]).path, "/contact/")
        self.assertEqual(parse_qs(urlparse(other_links[0]).query), {"sn_inquiry": ["general"]})
        self.assertEqual(parser.hrefs.count("#sn-booking"), 6)
        for string in ["$15", "$100", "$180", "$280", "$500", "USD 30", "50 minutes", "Monthly plans", "Quarterly plans"]:
            self.assertIn(string, html)
        for unwanted in ["PARTICULAR", "PRECIO", "por clase", "How to get started", "What can you practice?", "Your Spanish level"]:
            self.assertNotIn(unwanted, html)
        self.assertIn("background:#f5d5bb", html)
        self.assertNotIn("Ask about this plan", (ROOT / "assets/js/main.js").read_text())

    def test_integrates_with_wordpress_page(self):
        template = (ROOT / "page.php").read_text()
        functions = (ROOT / "functions.php").read_text()
        helper = (ROOT / "inc/classes-page.php").read_text()
        self.assertIn("spanishnova_render_classes_content()", template)
        self.assertIn("spanishnova_render_class_inquiry", template)
        self.assertIn("'/inc/classes-page.php'", functions)
        self.assertIn("admin_post_nopriv_spanishnova_class_inquiry", functions)
        self.assertIn("spanishnova_contact_result($preset)", functions)
        self.assertIn("wp_nonce_field('spanishnova_contact'", helper)
        inquiry = helper.split("function spanishnova_render_class_inquiry(", 1)[1].split("function spanishnova_render_classes_content(", 1)[0]
        booking = helper.split("function spanishnova_render_booking_form(", 1)[1].split("function spanishnova_handle_booking(", 1)[0]
        self.assertNotIn('name="name"', inquiry)
        self.assertIn('type="email" name="email"', inquiry)
        self.assertIn("spanishnova_render_booking_form();", helper)
        self.assertIn('id="sn-booking"', booking)
        self.assertIn('name="action" value="spanishnova_booking"', booking)
        self.assertIn("wp_nonce_field('spanishnova_contact','nonce',false)", booking)
        self.assertIn('name="name"', booking)
        self.assertIn('type="email" name="email"', booking)
        for field in ("plan", "day", "hour", "zone", "level"):
            self.assertIn(f'name="{field}"', booking)
        self.assertIn("admin_post_spanishnova_booking", helper)
        self.assertIn("admin_post_nopriv_spanishnova_booking", helper)
        self.assertIn("spanishnova_contact_result()", helper)
        script = (ROOT / "assets/js/info-pages.js").read_text(encoding="utf-8")
        self.assertIn("[data-book-plan]", script)
        self.assertIn("sn-book-plan", script)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_inquiry_and_slug_runtime(self):
        harness = r"""
define('ABSPATH', true);
define('OBJECT','OBJECT');
$GLOBALS['actions'] = [];
$GLOBALS['posts'] = [];
$GLOBALS['cap'] = true;
$GLOBALS['mail'] = [];
$GLOBALS['limited'] = false;
define('MINUTE_IN_SECONDS',60);
function add_action($hook,$cb,...$rest){$GLOBALS['actions'][$hook][]=$cb;}
function add_filter($hook,$cb,...$rest){}
function is_wp_error($v){return false;}
function get_page_by_path($slug,...$rest){return $GLOBALS['posts'][$slug]??null;}
function get_template_directory(){return getcwd();}
function wp_insert_post($data,...$rest){
    $GLOBALS['inserted'][]=$data;
    $GLOBALS['posts'][$data['post_name']]=new WP_Post(9,$data['post_name'],$data['post_title'],$data['post_content'],$data['post_status']);
    return 9;
}
function get_permalink($p){return home_url('/'.$p->post_name.'/');}
function home_url($path){return 'https://example.test'.$path;}
function current_user_can(...$args){return $GLOBALS['cap'];}
function wp_doing_ajax(){return false;}
function wp_unique_post_slug($slug,...$args){return $slug;}
function wp_update_post($data,...$args){
    $post=$GLOBALS['posts']['classes-2']; unset($GLOBALS['posts']['classes-2']);
    $post->post_name=$data['post_name'];$GLOBALS['posts'][$data['post_name']]=$post;return $post->ID;
}
function get_post_field($name,$id){return $GLOBALS['posts']['classes']->post_name;}
function update_post_meta(...$args){$GLOBALS['migration']=$args;}
function sanitize_key($s){return preg_replace('/[^a-z0-9_-]/','',strtolower($s));}
function wp_unslash($s){return $s;}
function is_page($slug){return $slug==='contact';}
function is_404(){return false;}
function is_search(){return false;}
function check_ajax_referer(...$args){return $GLOBALS['nonce']??true;}
function sanitize_text_field($s){return trim($s);}
function sanitize_email($s){return trim($s);}
function sanitize_textarea_field($s){return trim($s);}
function is_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL);}
function wp_salt($key){return 'test';}
function get_transient($key){return $GLOBALS['limited'];}
function set_transient(...$args){}
function wp_mail(...$args){$GLOBALS['mail'][]=$args;return true;}
class WP_Post {
    function __construct(public $ID,public $post_name,public $post_title,public $post_content,
        public $post_status='publish',public $post_password='',public $post_type='page',public $post_parent=0){}
}
function check($condition,$label){if(!$condition)throw new Exception($label);}
require 'inc/classes-page.php';
require 'inc/seo.php';
$_SERVER['REQUEST_METHOD']='GET';
$alias = new WP_Post(3,'classes-2','Classes','<div id="sn-classes-layout"></div>');
$GLOBALS['posts']=['classes-2'=>$alias];
check(spanishnova_classes_url()==='https://example.test/classes-2/','valid alias URL');
$normalize=$GLOBALS['actions']['admin_init'][0];
$GLOBALS['cap']=false; $normalize();
check(isset($GLOBALS['posts']['classes-2']),'no unauthorised rename');
$GLOBALS['cap']=true;
$GLOBALS['posts']['classes']=new WP_Post(4,'classes','Other page','different');
$normalize();
check(isset($GLOBALS['posts']['classes-2']) && $GLOBALS['posts']['classes']->ID===4,'no collision overwrite');
unset($GLOBALS['posts']['classes']);
$normalize();
check(spanishnova_classes_url()==='https://example.test/classes/' && $GLOBALS['posts']['classes']->ID===3,'safe same-ID slug normalization');
check($GLOBALS['migration']===[3,'_sn_classes_alias_migrated','classes-2'],'redirect provenance');
$GLOBALS['inserted']=[];
spanishnova_ensure_classes_page();
check(count($GLOBALS['inserted'])===0,'existing Classes page is preserved');
$GLOBALS['posts']=['classes'=>new WP_Post(4,'classes','Other page','different','draft')];
spanishnova_ensure_classes_page();
check(count($GLOBALS['inserted'])===0,'draft or unrelated page is preserved');
$GLOBALS['posts']=['classes-2'=>$alias];
spanishnova_ensure_classes_page();
check(count($GLOBALS['inserted'])===0,'existing alias is preserved');
$GLOBALS['posts']=[];
$GLOBALS['cap']=false;
spanishnova_ensure_classes_page();
check(count($GLOBALS['inserted'])===0,'no creation without permission');
$GLOBALS['cap']=true;
spanishnova_ensure_classes_page();
check(count($GLOBALS['inserted'])===1 && spanishnova_classes_url()==='https://example.test/classes/','missing Classes page is published at the canonical path');
spanishnova_ensure_classes_page();
check(count($GLOBALS['inserted'])===1,'creation is idempotent');
$_GET=['sn_inquiry'=>'classes','sn_plan'=>'quarterly'];
check(spanishnova_requested_class_inquiry()==='quarterly','quarterly query');
check(spanishnova_seo_noindex(),'inquiry noindex');
$_GET=['sn_inquiry'=>'promotion'];check(spanishnova_requested_class_inquiry()==='promotion','promotion query');
$_GET=['sn_inquiry'=>'general'];check(spanishnova_requested_class_inquiry()==='general','general query');
$_GET=['sn_inquiry'=>'classes','sn_plan'=>'other'];check(spanishnova_requested_class_inquiry()==='','reject invalid plan');
check(spanishnova_class_inquiry('other')===null,'reject unknown inquiry');
check(array_keys(spanishnova_booking_plans())===['single','monthly-2','monthly-4','quarterly-2','quarterly-4','promotion'],'booking plan keys match every CTA');
$standard=spanishnova_booking_options(false); $promo=spanishnova_booking_options(true);
check($standard[0]===['Monday','Tuesday','Wednesday','Thursday'],'standard booking days');
check($promo[0]===['Friday','Saturday'],'promotion booking days');
check(!in_array('08:00',$standard[1],true) && !in_array('10:00',$standard[1],true) && !in_array('13:00',$standard[1],true),'standard reserved times excluded');
$source=file_get_contents('functions.php');
$start=strpos($source,'function spanishnova_contact_result(');
$end=strpos($source,'function spanishnova_handle_contact(', $start);
eval(substr($source,$start,$end-$start));
$_POST=['email'=>'test@example.test','message'=>'Please send availability.'];
check(spanishnova_contact_result()['status']===400,'general widget still needs name');
check(spanishnova_contact_result(spanishnova_class_inquiry('monthly'))['status']===200,'inquiry requires email and prefilled message only');
check(count($GLOBALS['mail'])===1 && strpos($GLOBALS['mail'][0][1],'Monthly')!==false,'distinct subject; mail stub only');
$GLOBALS['nonce']=false;
check(spanishnova_contact_result(spanishnova_class_inquiry('promotion'))['status']===403,'nonce enforced');
$GLOBALS['nonce']=true;
$GLOBALS['limited']=true;
check(spanishnova_contact_result(spanishnova_class_inquiry('promotion'))['status']===429,'rate limit enforced');
"""
        result = subprocess.run(["php", "-r", harness], cwd=ROOT, capture_output=True, text=True)
        self.assertEqual(result.returncode, 0, result.stdout + result.stderr)

if __name__ == "__main__":
    unittest.main()
