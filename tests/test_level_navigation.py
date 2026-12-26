"""Level labels, lesson route metadata and transitions across levels."""
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class LevelNavigationTests(unittest.TestCase):
    def test_menu_homepage_and_route_share_level_labels(self):
        header = (ROOT / "header.php").read_text(encoding="utf-8")
        home = (ROOT / "front-page.php").read_text(encoding="utf-8")
        roadmap = (ROOT / "taxonomy-level_tax.php").read_text(encoding="utf-8")
        self.assertIn('id="sn-menu-levels"', header)
        self.assertIn('aria-controls="sn-menu-levels"', header)
        self.assertIn("spanishnova_learning_level_links()", header)
        self.assertIn("spanishnova_learning_levels()", home)
        self.assertIn("spanishnova_level_label($level_slug)", roadmap)
        self.assertIn("spanishnova_learning_level_links()", roadmap)
        self.assertIn('id="sn-module-', roadmap)
        self.assertIn('aria-label="Previous and next learning levels"', roadmap)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_route_context_and_next_level_use_actual_curriculum(self):
        script = r"""<?php
define('ABSPATH', __DIR__);
define('ARRAY_A', 'ARRAY_A');
define('HOUR_IN_SECONDS', 3600);
function add_action(...$args) {}
function get_template_directory(){ return getcwd(); }
function get_current_blog_id(){ return 1; }
function get_option($key,$default=null){ return $default; }
function get_transient($key){return false;}
function set_transient(...$args){}
function is_wp_error($value){return false;}
function spanishnova_lesson_types(){return ['grammar','vocabulary','practice','readings','conversations','resource'];}
function sanitize_title($value){return strtolower(str_replace(' ','-',$value));}
function wp_get_object_terms($id,$tax,$args){return $id===1?['beginner']:[];}
function get_term_by($field,$value,$tax){return (object)['slug'=>$value,'name'=>$value];}
function get_term_link($term){return '/level/'.$term->slug.'/';}
function get_permalink($id){return '/lesson/'.$id.'/';}
function get_the_title($id){return 'Lesson '.$id;}
function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_attr($value){return esc_html($value);}
function esc_url($value){return esc_html($value);}
function get_post_type($id){return 'grammar';}
function get_posts($args){return [99,100];}
function get_the_terms($id,$tax){return [(object)['slug'=>'starter','name'=>'Starter']];}
class FakeDB {
    public $posts='posts';
    function prepare($sql,$params){return $sql;}
    function get_results($sql,$format){
        return [
            ['ID'=>1,'post_type'=>'grammar','post_name'=>'ser-presente','post_title'=>'SER'],
            ['ID'=>2,'post_type'=>'vocabulary','post_name'=>'professions','post_title'=>'Professions'],
            ['ID'=>3,'post_type'=>'grammar','post_name'=>'time-and-dates','post_title'=>'Time and dates'],
            ['ID'=>4,'post_type'=>'vocabulary','post_name'=>'a2-vocabulary-work-schedules-and-activities','post_title'=>'Work schedules'],
            ['ID'=>5,'post_type'=>'conversations','post_name'=>'moderate-discussion-agreements','post_title'=>'Lead a discussion'],
        ];
    }
}
$wpdb=new FakeDB();
require 'inc/lesson-navigation.php';
require 'inc/lesson-meta.php';
function check($value,$message){if(!$value)throw new RuntimeException($message);}
$links=spanishnova_learning_level_links();
check(array_column($links,'code') === ['A1','A2','B1','B2','C1','C2'],'CEFR ordering');
check($links['starter']['label']==='A1 · Starter','shared label');
$route=sn_lesson_route(1);
check($route['level']==='starter' && $route['module']===1 && $route['unit_number']===2,'actual route overrides mismatched taxonomy');
check($route['module_label']==='Identity and descriptions' && $route['unit']==='Introducing and describing people','actual module and unit names');
check($route['next']===2 && $route['next_level']==='','ordinary next lesson preserved');
ob_start();spanishnova_render_lesson_header(1,'Grammar','/grammar');$html=ob_get_clean();
check(strpos($html,'Module 1 · Identity and descriptions')!==false,'header module');
check(strpos($html,'Unit 2 · Introducing and describing people')!==false,'header unit');
check(strpos($html,'/level/starter/#sn-module-1-unit-2')!==false,'unit deep link');
$route=sn_lesson_route(3);
check($route['next']===0 && $route['next_level']==='beginner','last published A1 lesson offers A2');
ob_start();sn_render_lesson_navigation(3);$html=ob_get_clean();
check(strpos($html,'Next level')!==false && strpos($html,'A2 · Beginner')!==false && strpos($html,'/level/beginner/')!==false,'next level CTA');
check(sn_lesson_route(5)['next_level']==='','no fictitious level after C2');
$route=sn_lesson_route(99);
check(!isset($route['module']) && !isset($route['next_level']) && $route['next']===100,'unmapped lesson does not invent a route');
"""
        result = subprocess.run(["php"], input=script, text=True, cwd=ROOT, capture_output=True)
        self.assertEqual(result.returncode, 0, result.stderr)


if __name__ == "__main__":
    unittest.main()
