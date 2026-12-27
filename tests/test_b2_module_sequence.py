"""B2 module and unit names, the merged units, and practices placed after their grammar."""
import csv
import unittest
from pathlib import Path

ROUTE_PLAN = Path(__file__).resolve().parents[1] / "docs/content-system/route-plan"


def read_csv(name):
    with (ROUTE_PLAN / name).open(encoding="utf-8-sig", newline="") as handle:
        return list(csv.DictReader(handle))


class B2ModuleSequence(unittest.TestCase):
    def setUp(self):
        self.rows = [r for r in read_csv("route-inventory.csv") if r["Nivel"].startswith("B2")]
        self.units = {}
        for row in self.rows:
            if row["Tipo"] == "Unidad":
                current = self.units.setdefault((row["Módulo"], row["Nombre del módulo"], row["Unidad"]), [])
            else:
                current.append(row["Slug"])

    def test_modules_and_units(self):
        self.assertEqual(list(self.units), [
            ("1", "Describing people", "Relationships"), ("1", "Describing people", "Reasons"),
            ("2", "Hopes and requests", "The subjunctive"), ("2", "Hopes and requests", "Wishes"),
            ("3", "Reactions and opinions", "Reactions"), ("3", "Reactions and opinions", "Opinions"),
            ("4", "Searches and plans", "What I need"), ("4", "Searches and plans", "Future plans"),
            ("5", "Instructions and complaints", "Instructions"),
            ("5", "Instructions and complaints", "Complaints"),
            ("6", "Different outcomes", "What if"), ("7", "Reporting", "What they said")])

    def test_merged_units_keep_every_lesson(self):
        self.assertEqual(self.units[("6", "Different outcomes", "What if")], [
            "subjuntivo-imperfecto", "b2-practice-form-hypothetical-statements",
            "condicional-subjuntivo-imperfecto", "discuss-an-alternative-outcome"])
        self.assertEqual(self.units[("7", "Reporting", "What they said")], [
            "b2-vocabulary-journalism-and-mass-media", "estilo-indirecto-introduccion",
            "estilo-indirecto-cambios-temporales", "b2-practice-transform-reported-statements"])

    def test_practices_follow_their_grammar_in_the_same_unit(self):
        unit_of = {slug: slugs for slugs in self.units.values() for slug in slugs}
        links = [link for link in read_csv("grammar-practice-links.csv") if link["grammar_slug"] in unit_of]
        self.assertTrue(links)
        for link in links:
            grammar, practice = link["grammar_slug"], link["practice_slug"]
            with self.subTest(practice=practice):
                self.assertIn(practice, unit_of[grammar])
                self.assertLess(unit_of[grammar].index(grammar), unit_of[grammar].index(practice))


if __name__ == "__main__":
    unittest.main()
