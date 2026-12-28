"""Placement test: questions follow the curriculum route and the page data links published lessons."""
import csv
import json
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]
QUESTIONS = json.loads((ROOT / 'inc/level-test-questions.json').read_text(encoding='utf-8'))


def route():
    with (ROOT / 'docs/content-system/route-plan/route-inventory.csv').open(encoding='utf-8-sig', newline='') as source:
        return list(csv.DictReader(source))


class LevelTestTests(unittest.TestCase):
    def test_every_module_has_a_question_from_its_own_lessons(self):
        module_of, modules = {}, {}
        for row in route():
            level = row['Nivel'][:2]
            modules.setdefault(level, set()).add(row['Módulo'])
            if row['Slug']:
                module_of[level, row['Slug']] = row['Módulo']
        self.assertEqual(list(QUESTIONS), ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'])
        for level, items in QUESTIONS.items():
            for item in items:
                self.assertIn((level, item['slug']), module_of)
            self.assertEqual({module_of[level, item['slug']] for item in items}, modules[level], level)

    def test_question_shapes(self):
        for items in QUESTIONS.values():
            for item in items:
                self.assertTrue(item['why'] and item['lesson'])
                if item['type'] == 'choose':
                    self.assertEqual(len(set(item['options'])), 4)
                elif item['type'] == 'write':
                    self.assertTrue(item['answers'])
                    self.assertIn('___', item['prompt'])
                elif item['type'] == 'order':
                    self.assertGreater(len(item['words']), 2)
                else:
                    self.assertEqual(item['type'], 'mistake')
                    self.assertLess(item['wrong'], len(item['parts']))
                    self.assertNotEqual(item['parts'][item['wrong']], item['correction'])

    @unittest.skipUnless(shutil.which('php'), 'PHP is not installed')
    def test_page_data_links_only_published_lessons(self):
        script = r"""
define('ABSPATH', '/');
function get_template_directory() { return getcwd(); }
function get_permalink($id) { return 'https://test.invalid/lesson-' . $id . '/'; }
function get_post_field($field, $id) { return [1=>'greetings', 2=>'ser-presente', 3=>'estar-presente'][$id]; }
function home_url($path) { return 'https://test.invalid' . $path; }
require 'inc/level-route-curriculum.php';
function sn_curriculum_index() { return ['starter'=>[['id'=>1,'module'=>1],['id'=>2,'module'=>1],['id'=>3,'module'=>2]]]; }
function get_current_blog_id() { return 1; }
function get_term_by() { return (object)['slug'=>'starter']; }
function is_wp_error() { return false; }
function get_term_link() { return 'https://test.invalid/level/'; }
require 'inc/level-test.php';
echo json_encode(spanishnova_level_test_data());
"""
        run = subprocess.run(['php', '-r', script], cwd=ROOT, check=True, capture_output=True, text=True)
        levels = {level['code']: level for level in json.loads(run.stdout)['levels']}
        self.assertEqual(len(levels), 6)
        starter = levels['A1']
        self.assertEqual(starter['modules'][0]['url'], 'https://test.invalid/lesson-1/')
        self.assertEqual(starter['modules'][2]['url'], '')
        self.assertEqual(starter['questions'][0]['url'], 'https://test.invalid/lesson-2/')
        self.assertEqual(starter['questions'][0]['module'], 1)
        self.assertEqual(starter['questions'][3]['url'], '')
        self.assertEqual(levels['C2']['url'], '')
        self.assertTrue(all(q['module'] for level in levels.values() for q in level['questions']))


if __name__ == '__main__':
    unittest.main()
