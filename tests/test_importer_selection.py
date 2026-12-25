import csv
import sys
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))

import upload_posts
from spanishnova_upload import local, roadmap, uploader

FIELDS = ["pk_grammar", "base_slug", "cpt", "lesson_type", "public_title",
          "status", "wp_post_id", "wp_slug", "wp_status", "last_wp_upload_modified_gmt"]


def row(slug="lesson", pk="001", **extra):
    return dict(pk_grammar=pk, base_slug=slug, cpt="grammar", lesson_type="tense",
                public_title=slug, status="planned", **extra)


class ImporterSelectionTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.csv = self.root / "roadmap.csv"
        self.html = self.root / "html"
        self.html.mkdir()
        self.grammar = self.html / "grammar"
        self.grammar.mkdir()
        self.patch = patch.object(uploader, "HTML_ROOT", self.html)
        self.patch.start()
        self.addCleanup(self.patch.stop)

    def write(self, rows):
        with self.csv.open("w", newline="", encoding="utf-8") as handle:
            writer = csv.DictWriter(handle, fieldnames=FIELDS)
            writer.writeheader()
            writer.writerows(rows)
        return self.csv.read_bytes()

    def file(self, relative, text="content"):
        path = self.html / relative
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(text)
        return path

    def test_duplicate_slug_lookup_fails_without_mutation(self):
        before = self.write([row(), row(pk="002"), row("unique", "003")])
        with self.assertRaisesRegex(SystemExit, "Ambiguous roadmap"):
            roadmap.find_row_by_slug("lesson", self.csv)
        self.assertEqual(roadmap.find_row_by_slug("unique", self.csv)["pk_grammar"], "003")
        with self.assertRaisesRegex(SystemExit, "Ambiguous roadmap"):
            roadmap.load_roadmap(self.csv)
        self.assertEqual(self.csv.read_bytes(), before)

    def test_duplicate_slug_status_and_tracking_fail_without_csv_writes(self):
        before = self.write([row(), row(pk="002")])
        for operation in (
            lambda: roadmap.update_roadmap_status("lesson", "draft", self.csv),
            lambda: upload_posts.update_roadmap_upload_tracking("lesson", {"id": 9}, self.csv),
        ):
            with self.assertRaisesRegex(SystemExit, "Ambiguous roadmap"):
                operation()
            self.assertEqual(self.csv.read_bytes(), before)

    def test_pk_identity_change_and_duplicate_pk_rejected(self):
        before = self.write([row(pk="002")])
        with self.assertRaisesRegex(SystemExit, "identity changed"):
            upload_posts.update_roadmap_upload_tracking("lesson", {"id": 9}, self.csv, expected_row=row())
        self.assertEqual(self.csv.read_bytes(), before)
        self.write([row(), row("other")])
        with self.assertRaisesRegex(SystemExit, "primary key"):
            roadmap.find_row_by_slug("lesson", self.csv)

    def test_unique_tracking_updates_only_target(self):
        self.write([row("other", "002"), row()])
        upload_posts.update_roadmap_upload_tracking("lesson", {"id": 19, "slug": "lesson", "status": "draft"}, self.csv, expected_row=row())
        _, rows = roadmap.read_roadmap_rows(self.csv)
        self.assertEqual(rows[0]["status"], "planned")
        self.assertEqual(rows[1]["wp_post_id"], "19")

    def test_duplicate_html_blocks_upload_before_network(self):
        before = self.write([row()])
        self.file("grammar/lesson.html")
        self.file("grammar/tenses/lesson.html", "different")
        with patch.object(upload_posts, "wp_request") as wp:
            with self.assertRaisesRegex(SystemExit, "Ambiguous HTML"):
                upload_posts.protected_upload_one({}, row(), self.csv)
            wp.assert_not_called()
        self.assertEqual(self.csv.read_bytes(), before)

    def test_exact_nested_or_root_supported_and_variants_not_substituted(self):
        nested = self.file("grammar/tenses/lesson.html")
        self.assertEqual(uploader.find_html(row(), known_slugs=set()), nested)
        nested.unlink()
        legacy = self.file("grammar/lesson.html")
        self.assertEqual(uploader.find_html(row(), known_slugs=set()), legacy)
        legacy.unlink()
        self.file("grammar/lesson-old.html")
        self.assertFalse(uploader.find_html(row(), known_slugs=set()).exists())

    def test_unregistered_variants_block_but_distinct_roadmap_lessons_do_not(self):
        exact = self.file("grammar/lesson.html")
        self.file("grammar/lesson-old.html")
        with self.assertRaisesRegex(SystemExit, "Ambiguous HTML variants"):
            uploader.find_html(row(), known_slugs=set())
        self.assertEqual(uploader.find_html(row(), known_slugs={"lesson-old"}), exact)

    def test_html_symlink_escape_rejected(self):
        outside = self.root / "outside.html"
        outside.write_text("not inside CPT")
        (self.grammar / "lesson.html").symlink_to(outside)
        with self.assertRaisesRegex(SystemExit, "escapes"):
            uploader.find_html(row(), known_slugs=set())

    def test_html_symlinked_format_directory_escape_rejected(self):
        outside = self.root / "outside"
        outside.mkdir()
        (outside / "lesson.html").write_text("not inside CPT")
        (self.grammar / "tenses").symlink_to(outside, target_is_directory=True)
        with self.assertRaisesRegex(SystemExit, "escapes"):
            uploader.find_html(row(), known_slugs=set())

    def test_unsafe_slug_or_content_type_rejected(self):
        for slug in ("../lesson", "/absolute", "C:drive", "folder\\lesson"):
            with self.assertRaisesRegex(SystemExit, "Invalid"):
                uploader.find_html(row(slug), known_slugs=set())

    def test_local_batch_ambiguous_row_does_not_start_wordpress(self):
        before = self.write([row(), row(pk="002")])
        with patch.object(local, "local_runtime") as runtime:
            with self.assertRaisesRegex(SystemExit, "Ambiguous roadmap"):
                local.local_batch("grammar", self.csv, ["lesson"])
            runtime.assert_not_called()
        self.assertEqual(self.csv.read_bytes(), before)

    def test_duplicate_wp_results_and_missing_tracked_id_fail(self):
        with patch.object(upload_posts, "wp_request", return_value=[{"id": 1, "slug": "lesson"}, {"id": 2, "slug": "lesson"}]):
            with self.assertRaisesRegex(SystemExit, "Ambiguous WordPress slug"):
                upload_posts.find_existing_post({}, row())
        with patch.object(upload_posts, "wp_request", side_effect=SystemExit("HTTP 404")) as wp:
            with self.assertRaisesRegex(SystemExit, "HTTP 404"):
                upload_posts.find_existing_post({}, row(wp_post_id="99"))
            self.assertEqual(wp.call_count, 1)

    def test_sync_statuses_fails_before_network_on_duplicate(self):
        before = self.write([row(), row(pk="002")])
        with patch.object(uploader, "wp_request") as wp:
            with self.assertRaisesRegex(SystemExit, "Ambiguous roadmap"):
                uploader.sync_statuses({}, self.csv)
            wp.assert_not_called()
        self.assertEqual(self.csv.read_bytes(), before)

    def test_unique_title_with_wrong_slug_rejected(self):
        response = [{"id": 1, "slug": "other", "title": {"rendered": "lesson"}}]
        with patch.object(upload_posts, "wp_request", side_effect=[[], response]):
            with self.assertRaisesRegex(SystemExit, "slug differs"):
                upload_posts.find_existing_post({}, row())

    def test_existing_published_post_never_reverted_to_draft(self):
        before = self.write([row(wp_post_id="99", wp_slug="lesson", last_wp_upload_modified_gmt="2026-05-01T00:00:00")])
        self.file("grammar/lesson.html")
        existing = {"id": 99, "slug": "lesson", "status": "publish", "modified_gmt": "2026-04-01T00:00:00"}
        with patch.object(upload_posts, "wp_request", return_value=existing) as wp:
            with self.assertRaisesRegex(SystemExit, "published"):
                upload_posts.protected_upload_one({}, roadmap.find_row_by_slug("lesson", self.csv), self.csv)
            self.assertEqual(wp.call_count, 1)
            self.assertNotEqual(wp.call_args.kwargs.get("method"), "POST")
        self.assertEqual(self.csv.read_bytes(), before)

    def test_dry_run_route_payload_does_not_create_terms(self):
        with patch.object(uploader, "get_term_id", return_value=1) as get_term:
            self.assertEqual(uploader.route_payload({}, row(post_tags="test"), create_tags=False), {"tags": [1]})
            get_term.assert_called_once_with({}, "tags", "test", create=False)

    def test_duplicate_wp_exact_titles_rejected(self):
        response = [{"id": 1, "title": {"rendered": "lesson"}}, {"id": 2, "title": {"rendered": "lesson"}}]
        with patch.object(upload_posts, "wp_request", side_effect=[[], response]):
            with self.assertRaisesRegex(SystemExit, "Ambiguous WordPress title"):
                upload_posts.find_existing_post({}, row())


if __name__ == "__main__":
    unittest.main()
