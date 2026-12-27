"""B1 module and unit names, the imperfect units, and practices placed after their grammar."""
import csv
import unittest
from pathlib import Path

ROUTE_PLAN = Path(__file__).resolve().parents[1] / "docs/content-system/route-plan"


def read_csv(name):
    with (ROUTE_PLAN / name).open(encoding="utf-8-sig", newline="") as handle:
        return list(csv.DictReader(handle))


class B1ModuleSequence(unittest.TestCase):
    def setUp(self):
        self.rows = [r for r in read_csv("route-inventory.csv") if r["Nivel"].startswith("B1")]
        self.units = {}
        for row in self.rows:
            if row["Tipo"] == "Unidad":
                current = self.units.setdefault((row["Módulo"], row["Nombre del módulo"], row["Unidad"]), [])
            else:
                current.append(row["Slug"])

    def test_modules_and_units(self):
        self.assertEqual(list(self.units), [
            ("1", "Past habits", "How it was"), ("1", "Past habits", "Irregular verbs"),
            ("2", "Stories", "Changed plans"), ("2", "Stories", "What happened"),
            ("3", "Object pronouns", "Who received it"), ("3", "Object pronouns", "Together"),
            ("4", "Experiences and changes", "Have you ever?"),
            ("4", "Experiences and changes", "What has changed"),
            ("4", "Experiences and changes", "Before that"),
            ("5", "The future", "Predictions"), ("5", "The future", "What if?"),
            ("6", "Advice", "Suggestions"), ("6", "Advice", "Imagining"),
            ("7", "Opinions", "Explaining ideas")])

    def test_irregular_imperfect_is_taught_together(self):
        self.assertEqual(self.units[("1", "Past habits", "Irregular verbs")], [
            "imperfecto-ser-ir-ver", "imperfecto-irregular-verbos-accion", "childhood-memory"])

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
