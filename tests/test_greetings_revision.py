"""The first A1 lesson must not ask for verbs that are taught later."""
import json
import re
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
LESSON = ROOT / "docs/content-system/generated/html/vocabulary/greetings-and-introductions.html"


class GreetingsRevisionTests(unittest.TestCase):
    def test_no_verbs_taught_later(self):
        for path in (LESSON, ROOT / "docs/content-system/generated/markdown/vocabulary/greetings-and-introductions.md"):
            text = path.read_text(encoding="utf-8")
            self.assertIsNone(re.search(r"\b(vivo|vives|hablo|hablas|tengo|tienes|dedicas)\b", text, re.I), path.name)

    def test_revision_is_guarded(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
        self.assertRegex(revisions["greetings-and-introductions"]["previous_text_sha256"], r"^[0-9a-f]{64}$")

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_fingerprint_ignores_format_but_not_words(self):
        script = r"""<?php
require 'scripts/spanishnova_upload/lesson_text.php';
$a = sn_lesson_text_sha256("<li><strong>Soy Daniel.</strong> – I'm Daniel.</li>");
if ($a !== sn_lesson_text_sha256("<li>\n<b>Soy Daniel.</b> – I&#8217;m Daniel.</li>\r\n")) exit(1);
if ($a === sn_lesson_text_sha256("<li>Soy David. – I'm David.</li>")) exit(2);
"""
        result = subprocess.run(["php"], input=script, text=True, cwd=ROOT, capture_output=True)
        self.assertEqual(result.returncode, 0, result.stderr)


if __name__ == "__main__":
    unittest.main()
