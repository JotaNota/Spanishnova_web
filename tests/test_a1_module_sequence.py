"""A1 module names, grammar grouping and level assignment for moved lessons."""
import csv
import json
import re
import shutil
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
from sync_lesson_levels import assignments  # noqa: E402

PROGRESSIVE = ["present-progressive", "present-progressive-practice"]


def lessons():
    with (ROOT / "docs/content-system/route-plan/route-inventory.csv").open(encoding="utf-8-sig", newline="") as handle:
        return [row for row in csv.DictReader(handle) if row["Tipo"] == "Lección"]


class A1ModuleSequence(unittest.TestCase):
    def test_modules(self):
        names = dict.fromkeys((r["Módulo"], r["Nombre del módulo"]) for r in lessons() if r["Nivel"].startswith("A1"))
        self.assertEqual(list(names), [
            ("1", "Identity"), ("2", "Places and objects"), ("3", "Family and daily life"),
            ("4", "Likes and abilities"), ("5", "Plans and places")])

    def test_units(self):
        with (ROOT / "docs/content-system/route-plan/route-inventory.csv").open(encoding="utf-8-sig", newline="") as handle:
            units = [r["Unidad"] for r in csv.DictReader(handle) if r["Nivel"].startswith("A1") and r["Tipo"] == "Unidad"]
        self.assertEqual(units, ["Introductions", "Describing people", "Numbers and time", "Where and how", "Around me", "Right now", "My family",
                                 "My duties", "Likes", "Abilities", "Going places"])

    def test_related_grammar_shares_a_module(self):
        module = {r["Slug"]: r["Módulo"] for r in lessons() if r["Nivel"].startswith("A1")}
        for group in (["tener-presente", "tener-que-deber", "adjetivos-posesivos"],
                      ["gustar-presente", "querer-preferir-necesitar"],
                      ["demostrativos-este-ese", "hay", "utiles-escolares-school-supplies"],
                      ["ir-lugar", "ir-presente"]):
            self.assertEqual(len({module[slug] for slug in group}), 1, group)

    def test_furniture_follows_hay(self):
        slugs = [r["Slug"] for r in lessons()]
        self.assertEqual(slugs.index("a1-vocabulary-furniture-and-household-objects"), slugs.index("hay") + 1)

    def test_numbers_days_and_time_close_module_one(self):
        slugs = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "1"]
        self.assertEqual(slugs[-3:], ["numbers", "meses-dias", "time-and-dates"])

    def test_tener_opens_my_family(self):
        slugs = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "3"]
        self.assertEqual(slugs[3:8], ["tener-presente", "a1-vocabulary-personal-belongings",
                                     "adjetivos-posesivos", "posesion-con-de", "familia-family"])

    def test_personal_information_closes_module_three(self):
        slugs = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "3"]
        self.assertEqual(slugs[-3:], ["tener-que-deber", "a1-vocabulary-work-and-workplaces",
                                      "a1-vocabulary-personal-information"])

    def test_likes_opens_with_grammar(self):
        slugs = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "4"]
        self.assertEqual(slugs[:4], ["gustar-presente", "querer-preferir-necesitar",
                                     "food-drinks-comida-bebida", "ordering-food"])

    def test_abilities_uses_hacer_and_poder_in_sports(self):
        slugs = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "4"]
        self.assertEqual(slugs[4:], ["hacer-presente", "poder-presente", "a1-vocabulary-sports", "saber-presente"])

    def test_household_activities_follow_the_regular_present(self):
        a2 = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A2")]
        household = "a1-vocabulary-household-activities"
        self.assertEqual(a2.index(household), a2.index("presente-indicativo-regulares") + 1)
        self.assertEqual({row["level"] for row in assignments([household])}, {"beginner"})

    def test_ir_opens_module_five(self):
        slugs = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "5"]
        self.assertEqual(slugs, ["ir-lugar", "directions-and-locations", "a1-vocabulary-transportation", "ir-presente"])

    def test_right_now_opens_module_three(self):
        a1 = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A1") and r["Módulo"] == "3"]
        self.assertEqual(a1[:3], ["basic-verbs", *PROGRESSIVE])
        a2 = [r["Slug"] for r in lessons() if r["Nivel"].startswith("A2") and r["Módulo"] == "1"]
        self.assertEqual(a2[-3:], ["presente-indicativo-irregulares", "a1-vocabulary-everyday-activities", "presente-vs-progressive"])
        self.assertEqual({row["level"] for row in assignments(PROGRESSIVE)}, {"starter"})

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_level_assignment_with_wordpress_stubs(self):
        source = (ROOT / "scripts/spanishnova_upload/local_upload.php").read_text(encoding="utf-8")
        block = re.search(r"/\* Match the level term.*?(?=/\* Explicit publication)", source, re.S).group(0)
        stubs = r"""<?php
class DB { public $posts='posts';
  function prepare($sql,...$a){return $a;}
  function get_col($a){return $a[1]==='missing'?[]:[7];} }
$wpdb=new DB(); $terms=['starter']; $backups=0;
function sn_result($v){echo json_encode($v),"\n";}
function sn_backup($p,$d){global $backups;$backups++;}
function get_term_by($f,$v,$t){return $v==='beginner'?(object)['term_id'=>2]:false;}
function is_wp_error($v){return false;}
function get_post($id){return (object)['ID'=>$id];}
function current_user_can(...$a){return true;}
function wp_get_object_terms(...$a){global $terms;return $terms;}
function wp_set_object_terms($id,$t,$tax,$append){global $terms;$terms=['beginner'];return $t;}
$ok=['slug'=>'present-progressive','cpt'=>'grammar','level'=>'beginner'];
$input=['backup_dir'=>'x','level_assignments'=>[$ok,$ok,['slug'=>'missing']+$ok,['level'=>'none']+$ok]];
register_shutdown_function(function(){global $backups;echo json_encode($backups),"\n";});
"""
        with tempfile.NamedTemporaryFile("w", suffix=".php", encoding="utf-8") as script:
            script.write(stubs + block)
            script.flush()
            result = subprocess.run(["php", script.name], text=True, capture_output=True)
        out = [json.loads(line) for line in result.stdout.splitlines()]
        self.assertEqual(result.returncode, 1, result.stderr)
        self.assertEqual([item.get("action") for item in out[:4]],
                         ["level-updated: beginner", "already-correct", None, None])
        self.assertEqual(out[4], 1)


if __name__ == "__main__":
    unittest.main()
