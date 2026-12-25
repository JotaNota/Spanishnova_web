"""Offline checks for the donation-request form (no real email or payment)."""
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]

class DonationsPageTests(unittest.TestCase):
    def test_content_and_form_contract(self):
        html = (ROOT / "content/wordpress-pages/donations.html").read_text()
        php = (ROOT / "inc/donations-page.php").read_text()
        self.assertNotIn("Buy Me a Coffee", html)
        self.assertNotIn("/contact/", html)
        self.assertIn('href="#sn-donate-form"', html)
        self.assertIn('id="sn-donate-form"', php)
        self.assertIn('name="sn_donation_amount"', php)
        self.assertIn('type="email"', php)
        self.assertIn("No payment is charged", php)
        self.assertIn("wp_nonce_field('spanishnova_contact'", php)
        self.assertNotIn('name="card', php)
        self.assertIn("admin_post_nopriv_spanishnova_donation_request", php)
        self.assertIn("spanishnova_render_donations_content()", (ROOT / "page.php").read_text())

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_validation_and_mail_contract(self):
        harness = r"""
define('ABSPATH', true);
function add_action(...$args){}
function wp_unslash($v){return $v;}
$GLOBALS['sent']=[];
function spanishnova_contact_result($inquiry=null,$message=null){
    $GLOBALS['sent'][]=[$inquiry,$message];
    return ['status'=>200,'message'=>'test'];
}
function check($v,$label){if(!$v)throw new Exception($label);}
require 'inc/donations-page.php';
foreach(['', '0', '0.99','1.234','1e3','-5','100000','5 USD'] as $raw){
    $_POST=['sn_donation_amount'=>$raw];
    check(spanishnova_donation_result()['status']===400,'invalid amount '.$raw);
}
check(count($GLOBALS['sent'])===0,'invalid amounts never send');
$_POST=['sn_donation_amount'=>'12.5','email'=>'test@example.test'];
check(spanishnova_donation_result()['status']===200,'valid request');
check(count($GLOBALS['sent'])===1,'one request');
check(strpos($GLOBALS['sent'][0][0]['subject'],'Donation request')!==false,'subject');
check(strpos($GLOBALS['sent'][0][1],'USD 12.50')!==false,'normalized amount');
"""
        run = subprocess.run(["php", "-r", harness], cwd=ROOT, capture_output=True, text=True)
        self.assertEqual(run.returncode, 0, run.stdout + run.stderr)

if __name__ == "__main__":
    unittest.main()
