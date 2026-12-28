"""Old addresses still listed by search engines must reach a current page."""
from pathlib import Path
import json
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


@unittest.skipUnless(shutil.which("php"), "PHP is not installed")
class OldAddressTests(unittest.TestCase):
    def visit(self, uri, is_404=True):
        code = """
        define('ABSPATH', '/'); $hook = null;
        function add_action($n, $f, $p = 10) { $GLOBALS['hook'] = [$n, $f, $p]; }
        function is_404() { return %s; }
        function wp_unslash($v) { return $v; }
        function home_url($p) { return 'https://example.test' . $p; }
        function wp_safe_redirect($u, $s) { echo $s . ' ' . $u; }
        $_SERVER['REQUEST_URI'] = %s;
        require %s; $hook[1]();
        """ % ("true" if is_404 else "false", json.dumps(uri), json.dumps(str(ROOT / "inc/old-addresses.php")))
        return subprocess.run(["php", "-r", code], capture_output=True, text=True, check=True).stdout

    def test_old_address_redirects_once_and_keeps_the_query(self):
        self.assertEqual(self.visit("/beach-playa-spanish/"), "301 https://example.test/vocabulary/beach-playa/")
        self.assertEqual(self.visit("/About-2?utm_source=x"), "301 https://example.test/about/?utm_source=x")

    def test_other_requests_are_left_alone(self):
        self.assertEqual(self.visit("/unknown/"), "")
        self.assertEqual(self.visit("/beach-playa-spanish/", is_404=False), "")

    def test_file_is_loaded(self):
        self.assertIn("/inc/old-addresses.php", (ROOT / "functions.php").read_text(encoding="utf-8"))


if __name__ == "__main__":
    unittest.main()
