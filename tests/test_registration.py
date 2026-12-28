"""Registration handler behaviour with stubbed WordPress functions."""
import json
from pathlib import Path
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]
HARNESS = r"""
define('ABSPATH','/');define('MINUTE_IN_SECONDS',60);define('DAY_IN_SECONDS',86400);define('WEEK_IN_SECONDS',604800);
class WP_Error{public $code;function __construct($c){$this->code=$c;}function get_error_code(){return $this->code;}}
class Redirected extends Exception{}
$input=json_decode($argv[1],true);
$log=['users'=>[],'mails'=>[],'signed'=>null,'posts'=>[],'admin'=>0,'url'=>''];$transients=['attempts'=>$input['attempts']??0];
function add_action(){} function add_filter(){} function do_action(){}
function spanishnova_tool($t,$a=[]){return '/?'.http_build_query(['sn_tool'=>$t]+$a);}
function spanishnova_form_value($n){return isset($_POST[$n])?wp_unslash($_POST[$n]):'';}
function wp_unslash($v){return stripslashes($v);} function wp_slash($v){return addslashes($v);}
function wp_salt(){return 'salt';} function sn_study_registration_open(){return true;} function is_user_logged_in(){global $input;return !empty($input['google']);}
function wp_verify_nonce($v,$a){return $v==='ok';} function sanitize_text_field($v){return strip_tags($v);}
function sanitize_email($v){return $v;} function is_email($v){return (bool)filter_var($v,FILTER_VALIDATE_EMAIL);}
function get_transient($k){global $transients;return $transients['attempts'];} function set_transient($k,$v){global $transients;$transients['attempts']=$v;}
function email_exists($e){return $e==='used@example.com';} function is_wp_error($v){return $v instanceof WP_Error;}
function wp_generate_password($n){return str_repeat('a',$n);} function current_time(){return 'now';}
function wp_insert_user($d){global $log;$log['users'][]=$d;return 7;} function update_user_meta(){}
function get_user_by(){return (object)['user_login'=>'learner'];} function wp_set_current_user(){}
function wp_set_auth_cookie($id,$r){global $log;$log['signed']=$id;} function wp_new_user_notification($i,$d,$w){global $log;$log['admin']+=$w==='admin';}
function add_option(){return true;} function delete_option(){} function get_posts(){return [];} function get_post_status(){return false;}
function wp_insert_post($p){global $log;$log['posts'][]=$p['post_status'];return 9;} function update_post_meta(){}
function wp_mail($to,$s,$b){global $log,$input;$log['mails'][]=[$to,$s,$b];return empty($input['mail_fails']);}
function user_can($id,$c){return $id===1;} function get_user_meta($id){return in_array($id,[1,2],true)?1:'';}
function wp_get_current_user(){return (object)['ID'=>7,'user_email'=>'ana@example.com'];} function get_current_user_id(){return 7;} function current_user_can(){return false;}
function sn_study_accounts_enabled(){return true;}
function home_url($p=''){return 'https://example.com'.$p;} function get_template_directory_uri(){return 'https://example.com/theme';}
function esc_html($v){return htmlspecialchars($v);} function esc_url($v){return $v;}
function wp_safe_redirect($u){global $log;$log['url']=$u;throw new Redirected;}
foreach(['newsletter','account-access','account-google','account-emails'] as $f)require "inc/$f.php";
$_POST=array_map('addslashes',$input['post']);
$log['link']=array_map(fn($id)=>sn_google_may_link(true,null,$id),[1,2,3]);
try{empty($input['google'])?sn_account_handle_register():sn_account_handle_finish();}catch(Redirected $e){}
echo json_encode($log);
"""


class RegistrationTests(unittest.TestCase):
    def register(self, post=None, **options):
        fields = {"sn_account_nonce": "ok", "name": "Ana O'Neil", "email": "ana@example.com", "password": "it's 1 secret",
                  "password_repeat": "it's 1 secret", "terms": "1", "newsletter": "1", **(post or {})}
        result = subprocess.run(["php", "-r", HARNESS, "--", json.dumps({"post": fields, **options})], cwd=ROOT,
                                check=True, capture_output=True, text=True)
        return json.loads(result.stdout)

    def test_learner_is_signed_in_and_newsletter_stays_pending(self):
        log = self.register()
        user = log["users"][0]
        self.assertEqual(user["role"], "subscriber")
        self.assertEqual(user["user_pass"], "it\\'s 1 secret")  # Slashed, like sign-in.
        self.assertEqual(log["signed"], 7)
        self.assertEqual(log["posts"], ["pending"])
        self.assertIn("status=welcome-confirm", log["url"])
        self.assertEqual(len(log["mails"]), 1)
        self.assertIn("mode=confirm", log["mails"][0][2])
        self.assertNotIn("Neil", log["mails"][0][2])

    def test_without_newsletter_only_a_welcome_email_is_sent(self):
        log = self.register({"newsletter": ""})
        self.assertEqual(log["posts"], [])
        self.assertNotIn("mode=confirm", log["mails"][0][2])
        self.assertTrue(log["url"].endswith("status=welcome"))

    def test_failed_email_does_not_block_the_account(self):
        log = self.register(mail_fails=True)
        self.assertEqual(log["signed"], 7)
        self.assertTrue(log["url"].endswith("status=welcome"))

    def test_google_joins_only_accounts_with_a_verified_address(self):
        # 1 can edit the site, 2 chose the password from an email, 3 only registered by email.
        self.assertEqual(self.register()["link"], [False, True, False])

    def test_google_learner_accepts_the_terms_in_the_last_step(self):
        log = self.register({"sn_account_nonce": "ok"}, google=True)
        self.assertEqual(log["users"], [])
        self.assertEqual(log["posts"], ["pending"])
        self.assertIn("status=welcome-confirm", log["url"])
        log = self.register({"terms": ""}, google=True)
        self.assertEqual(log["mails"], [])
        self.assertIn("status=terms", log["url"])

    def test_rejected_registrations_create_nothing(self):
        cases = [({"email": "used@example.com"}, {}, "email-used"), ({"password_repeat": "other one"}, {}, "password-match"),
                 ({"password": "short", "password_repeat": "short"}, {}, "status=password"), ({"password": "estaesmiclave", "password_repeat": "estaesmiclave"}, {}, "status=password"),
                 ({"password": "123456789", "password_repeat": "123456789"}, {}, "status=password"), ({"terms": ""}, {}, "terms"),
                 ({"password": "back\\slash1", "password_repeat": "back\\slash1"}, {}, "status=password"),
                 ({"sn_account_nonce": "bad"}, {}, "error"), ({"website": "x"}, {}, "error"), ({}, {"attempts": 10}, "too-many")]
        for post, options, status in cases:
            with self.subTest(status=status, post=post):
                log = self.register(post, **options)
                self.assertIn(status, log["url"])
                self.assertEqual((log["users"], log["mails"], log["signed"]), ([], [], None))


if __name__ == "__main__":
    unittest.main()
