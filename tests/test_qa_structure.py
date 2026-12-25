"""Regression tests for offline CSV and curriculum integrity checks."""
import csv
import tempfile
import unittest
from pathlib import Path

from scripts.qa_check import CONTENT, ROADMAPS, validate


class TestQAStructure(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.content = self.root / CONTENT
        for kind, (prefix, key, title, slug) in ROADMAPS.items():
            columns = list(dict.fromkeys([key, slug, title, "status", "cpt"]))
            self.write(self.roadmap(kind), columns, [{
                key: "unique-01", slug: "unique-01", title: "Lección, con tilde",
                "status": "planned", "cpt": kind,
            }])
        self.route = self.content / "route-plan" / "route-inventory.csv"
        self.route_fields = [
            "pk_route_item", "source_pk", "Nivel", "Módulo", "Nombre del módulo",
            "Unidad", "Tipo", "Lección", "CPT", "Slug", "Estado",
        ]
        self.unit = dict(zip(self.route_fields, [
            "route-1", "", "A1 · Starter", "1", "Primer módulo", "Unidad, uno",
            "Unidad", "", "", "", "Agrupador",
        ]))
        self.lesson = dict(zip(self.route_fields, [
            "route-2", "unique-01", "A1 · Starter", "1", "Primer módulo", "",
            "Lección", "Lección, con tilde", "Grammar", "unique-01", "Existe",
        ]))
        self.write(self.route, self.route_fields, [self.unit, self.lesson])

    def roadmap(self, kind):
        return self.content / "roadmaps" / f"{kind}-roadmap.csv"

    @staticmethod
    def write(path, fields, rows):
        path.parent.mkdir(parents=True, exist_ok=True)
        with path.open("w", encoding="utf-8-sig", newline="") as handle:
            writer = csv.DictWriter(handle, fieldnames=fields)
            writer.writeheader()
            writer.writerows(rows)

    def read_grammar(self):
        with self.roadmap("grammar").open(encoding="utf-8-sig", newline="") as handle:
            reader = csv.DictReader(handle)
            return reader.fieldnames, list(reader)

    def test_bom_quoted_commas_and_valid_link(self):
        before = self.route.read_bytes()
        self.assertEqual(validate(self.root), ([], []))
        self.assertEqual(self.route.read_bytes(), before)

    def test_duplicate_slug_warns_without_rejecting_other_rows(self):
        fields, rows = self.read_grammar()
        rows.append(dict(rows[0], pk_grammar="unique-02"))
        self.write(self.roadmap("grammar"), fields, rows)
        before = self.roadmap("grammar").read_bytes()
        errors, warnings = validate(self.root)
        self.assertFalse(errors)
        self.assertTrue(any("duplicate base_slug" in warning for warning in warnings))
        self.assertEqual(self.roadmap("grammar").read_bytes(), before)

    def test_duplicate_pk_fails(self):
        fields, rows = self.read_grammar()
        rows.append(dict(rows[0], base_slug="other"))
        self.write(self.roadmap("grammar"), fields, rows)
        self.assertTrue(any("duplicate identity" in error for error in validate(self.root)[0]))

    def test_missing_link_fails_but_does_not_modify_file(self):
        self.lesson["source_pk"] = "missing"
        self.write(self.route, self.route_fields, [self.unit, self.lesson])
        before = self.route.read_bytes()
        self.assertTrue(any("source_pk=" in error for error in validate(self.root)[0]))
        self.assertEqual(self.route.read_bytes(), before)

    def test_wrong_slug_for_link_fails(self):
        self.lesson["Slug"] = "different"
        self.write(self.route, self.route_fields, [self.unit, self.lesson])
        self.assertTrue(any("does not match source_pk" in error for error in validate(self.root)[0]))

    def test_pending_link_warns(self):
        self.lesson["source_pk"] = ""
        self.write(self.route, self.route_fields, [self.unit, self.lesson])
        errors, warnings = validate(self.root)
        self.assertFalse(errors)
        self.assertTrue(any("pending links" in warning for warning in warnings))

    def test_malformed_csv_fails(self):
        with self.route.open("a", encoding="utf-8", newline="") as handle:
            handle.write("short,row\n")
        self.assertTrue(any("expected " in error for error in validate(self.root)[0]))

    def test_unknown_cpt_and_missing_unit_fail(self):
        self.lesson["CPT"] = "unrecognized"
        self.write(self.route, self.route_fields, [self.lesson])
        errors, _ = validate(self.root)
        self.assertTrue(any("unknown lesson CPT" in error for error in errors))
        self.assertTrue(any("without title or unit" in error for error in errors))


if __name__ == "__main__":
    unittest.main()
