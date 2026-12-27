"""C1 module and unit names, vocabulary in the route, and practices placed after their grammar."""
import csv
import unittest
from pathlib import Path

ROUTE_PLAN = Path(__file__).resolve().parents[1] / "docs/content-system/route-plan"


def read_csv(name):
    with (ROUTE_PLAN / name).open(encoding="utf-8-sig", newline="") as handle:
        return list(csv.DictReader(handle))


class C1ModuleSequence(unittest.TestCase):
    def setUp(self):
        self.rows = [r for r in read_csv("route-inventory.csv") if r["Nivel"].startswith("C1")]
        self.units = {}
        for row in self.rows:
            if row["Tipo"] == "Unidad":
                current = self.units.setdefault((row["Módulo"], row["Nombre del módulo"], row["Unidad"]), [])
            else:
                current.append(row["Slug"])

    def test_modules_and_units(self):
        self.assertEqual(list(self.units), [
            ("1", "Reacting to past events", "Past reactions"),
            ("2", "Regrets and missed opportunities", "What could have happened"),
            ("2", "Regrets and missed opportunities", "Past and present"),
            ("3", "Conversations and interviews", "What they said"),
            ("4", "News and official notices", "Rules and procedures"),
            ("4", "News and official notices", "In the news"),
            ("5", "Accidents and changes", "Accidents"), ("5", "Accidents and changes", "Changes"),
            ("6", "Agreements", "Objections"), ("6", "Agreements", "Conditions"),
            ("7", "Opinions and writing", "Making your point")])

    def test_labor_unions_is_out_of_the_route(self):
        vocabulary = [r["Slug"] for r in self.rows if r["CPT"] == "Vocabulary"]
        self.assertEqual(vocabulary, [
            "c1-vocabulary-migration-and-citizenship",
            "c1-vocabulary-public-administration-and-bureaucracy",
            "c1-vocabulary-emergency-medicine-and-first-aid"])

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
