"""Public topic lists keep only approved topics, whatever keys WordPress returns."""
import json
import shutil
import subprocess
import unittest
from pathlib import Path

CATALOG = Path(__file__).resolve().parents[1] / "inc/topic-catalog.php"
CODE = r"""
define('ABSPATH', '/');
set_error_handler(function ($n, $message) { throw new ErrorException($message); });
class WP_Term { public $slug; function __construct($slug) { $this->slug = $slug; } }
function is_admin() { return false; } function is_wp_error($v) { return false; } function add_filter() {}
require %s;
$run = function ($terms) { return spanishnova_filter_public_topic_terms($terms, ['topic_tax'], [], null); };
$slugs = function ($terms) { return array_map(function ($t) { return $t->slug; }, $terms); };
echo json_encode([
    $slugs($run([2 => new WP_Term('daily-life'), 5 => new WP_Term('old-topic'), 7 => new WP_Term('travel')])),
    $slugs($run([new WP_Term('old-topic'), new WP_Term('food')])),
    $run([]), $run([4 => 'Food']),
]);
"""


@unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
class TopicCatalog(unittest.TestCase):
    def test_gaps_in_keys(self):
        result = subprocess.run(["php", "-r", CODE % json.dumps(str(CATALOG))], capture_output=True, text=True)
        self.assertEqual(json.loads(result.stdout), [["daily-life", "travel"], ["food"], [], {"4": "Food"}], result.stderr)
