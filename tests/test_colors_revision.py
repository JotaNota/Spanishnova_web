"""Colors comes before SER, TENER and possessives: it may only use noun phrases."""
import re
import unittest
from pathlib import Path

CONTENT = Path(__file__).resolve().parents[1] / "docs/content-system/generated"


class ColorsRevisionTests(unittest.TestCase):
    def test_only_noun_phrases(self):
        for path in (CONTENT / "html/vocabulary/colors.html", CONTENT / "markdown/vocabulary/colors.md"):
            text = path.read_text(encoding="utf-8")
            self.assertIsNone(re.search(r"\b(es|son|tengo|tienes|mi|mis|tu|tus)\b", text, re.I), path.name)
            self.assertNotIn("Preguntas", text)


if __name__ == "__main__":
    unittest.main()
