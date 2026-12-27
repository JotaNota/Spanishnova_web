"""A2 module and unit names, and the separate steps of the past tense module."""
import csv
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class A2ModuleSequence(unittest.TestCase):
    def setUp(self):
        with (ROOT / "docs/content-system/route-plan/route-inventory.csv").open(encoding="utf-8-sig", newline="") as handle:
            self.rows = [r for r in csv.DictReader(handle) if r["Nivel"].startswith("A2")]

    def test_modules_and_units(self):
        units = [(r["Módulo"], r["Nombre del módulo"], r["Unidad"]) for r in self.rows if r["Tipo"] == "Unidad"]
        self.assertEqual(units, [
            ("1", "Daily actions", "Every day"), ("1", "Daily actions", "Right now"),
            ("2", "Routines", "Personal care"), ("2", "Routines", "My day"),
            ("3", "Likes and health", "Affective verbs"), ("3", "Likes and health", "Health"),
            ("4", "Plans and problems", "Decisions"),
            ("5", "The past", "What I was doing"), ("5", "The past", "Regular past"),
            ("5", "The past", "Past routine"), ("5", "The past", "Irregular past"),
            ("6", "Shopping", "Choosing"), ("6", "Shopping", "Comparing")])

    def test_past_grammar_order(self):
        grammar = [r["Slug"] for r in self.rows if r["Módulo"] == "5" and r["CPT"] == "Grammar"]
        self.assertEqual(grammar, ["pasado-progresivo", "preterito-indefinido-regulares", "reflexivos-preterito",
                                   "preterite-hacer-ir", "preterito-irregular-raiz-u-1", "8278"])


if __name__ == "__main__":
    unittest.main()
