"""Regression checks for public Grammar navigation and Indicative backfill."""
import csv
from pathlib import Path
import re
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]
HEADER = ROOT / "header.php"
SEEDS = ROOT / "inc/taxonomy-seeds.php"
ROADMAP = ROOT / "docs/content-system/roadmaps/grammar-roadmap.csv"


class GrammarMenuTests(unittest.TestCase):
    def test_grammar_order_and_public_index_preserved(self):
        header = HEADER.read_text()
        self.assertIn("sn_public_term_ids($taxonomy, [$post_type])", header)
        self.assertIn("'include' => $ids", header)
        self.assertIn("$post_type === 'grammar' && $taxonomy === 'grammar_tax'", header)
        self.assertIn(
            "'tenses', 'verbs', 'moods', 'parts-of-speech', 'sentence-structure'",
            header,
        )
        self.assertIn("'indicative', 'subjunctive', 'imperative'", header)

    def test_backfill_slugs_are_unique_recorded_public_grammar_posts(self):
        source = SEEDS.read_text()
        slug_block = re.search(
            r"function spanishnova_indicative_lesson_slugs\(\) \{(.*?)\n\}",
            source,
            re.S,
        ).group(1)
        slugs = re.findall(r"'([^']+)'", slug_block)
        self.assertEqual(len(slugs), len(set(slugs)))
        self.assertIn("presente-indicativo-regulares", slugs)
        self.assertIn("pluscuamperfecto-indicativo", slugs)
        self.assertFalse(any("subjuntivo" in slug for slug in slugs))
        with ROADMAP.open(newline="", encoding="utf-8") as f:
            rows = list(csv.DictReader(f))
        for slug in slugs:
            matches = [
                row
                for row in rows
                if row["wp_slug"] == slug
                and row["wp_post_id"]
                and row["wp_status"] in {"publish", "published"}
                and row["cpt"] == "grammar"
            ]
            self.assertEqual(len(matches), 1, slug)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_menu_and_backfill_behavior(self):
        header = HEADER.read_text()
        closure = re.search(r"\$sn_menu_terms = function .*?\n\};", header, re.S).group(0)
        stub = r"""
define('ABSPATH', true);
function add_action(...$args) {}
function is_wp_error($v){return false;}
function sn_public_term_ids($tax,$types){return [1,2,3];}
function get_terms($args){
  if ($args['include'] !== [1,2,3]) throw new Exception('public-only');
  return [(object)['slug'=>'moods','name'=>'Moods'],(object)['slug'=>'tenses','name'=>'Tenses'],(object)['slug'=>'verbs','name'=>'Verbs']];
}
function check($condition,$message){if(!$condition)throw new Exception($message);}
"""
        behavior = r"""
check(array_column($sn_menu_terms('grammar','grammar_tax'),'slug') === ['tenses','verbs','moods'], 'grammar ordering');
check(array_column($sn_menu_terms('practice','grammar_tax'),'slug') === ['moods','tenses','verbs'], 'practice must stay unchanged');
$options=[];
$relationships=[1=>[100]];
$updates=0;
$queries=0;
$moods=(object)['term_id'=>99,'parent'=>0];
$indicative=(object)['term_id'=>101,'parent'=>0];
function get_term_by($field,$value,$tax){return $GLOBALS[$value];}
function wp_update_term($id,$tax,$args){$GLOBALS['indicative']->parent=$args['parent']; return ['term_id'=>$id];}
function has_term($term,$tax,$id){return in_array($term,$GLOBALS['relationships'][$id]??[],true);}
function wp_set_object_terms($id,$terms,$tax,$append){
  check($append===true && $tax==='grammar_tax','append without replacing taxonomy');
  $GLOBALS['relationships'][$id]=array_merge($GLOBALS['relationships'][$id]??[],$terms);
  $GLOBALS['updates']++;
  return $terms;
}
function get_option($key){return $GLOBALS['options'][$key]??false;}
function update_option($key,$value,$autoload){$GLOBALS['options'][$key]=$value;}
function lesson($id,$slug,$status='publish',$password='',$type='grammar'){
  return (object)['ID'=>$id,'post_name'=>$slug,'post_status'=>$status,'post_password'=>$password,'post_type'=>$type];
}
function get_posts($args){
  $GLOBALS['queries']++;
  check($args['post_type']==='grammar' && $args['post_status']==='publish' && !$args['has_password'],'query eligibility');
  return [
    lesson(1,'presente-indicativo-regulares'),
    lesson(2,'presente-indicativo-irregulares','draft'),
    lesson(3,'presente-indicativo-irregulares','publish','locked'),
    lesson(4,'presente-indicativo-irregulares','publish','','practice'),
    lesson(5,'opinion-indicativo-subjuntivo'),
  ];
}
require $argv[1];
spanishnova_backfill_indicative_v1();
spanishnova_backfill_indicative_v1();
check($relationships===[1=>[100,101]],'only eligible indicative, preserving term');
check($updates===1 && $queries===1,'versioned idempotence');
check($indicative->parent===99,'Moods parent');
spanishnova_add_indicative_on_save(6,lesson(6,'presente-indicativo-irregulares'));
spanishnova_add_indicative_on_save(6,lesson(6,'presente-indicativo-irregulares'));
check($relationships[6]===[101] && $updates===2,'future publish or save is idempotent');
"""
        subprocess.run(
            ["php", "-r", stub + closure + behavior, str(SEEDS)],
            check=True,
            capture_output=True,
            text=True,
        )


if __name__ == "__main__":
    unittest.main()
