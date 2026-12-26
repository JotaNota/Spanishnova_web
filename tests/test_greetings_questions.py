"""Regression cases for removing only the requested final questions."""
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class GreetingsQuestionsTests(unittest.TestCase):
    def test_repository_sources_already_omit_final_questions(self):
        for suffix, folder in [("md", "markdown"), ("html", "html")]:
            source = ROOT / "docs/content-system/generated" / folder / "vocabulary" / ("greetings-and-introductions." + suffix)
            self.assertNotIn("Preguntas – Questions", source.read_text(encoding="utf-8"))

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_only_exact_final_section_removed(self):
        script = r"""<?php
require 'scripts/spanishnova_upload/greetings_questions.php';
$previous='<section><h2>Greetings</h2><p>Hola</p></section>';
$questions='<ul><li>¿Cómo te llamas?</li><li>¿De dónde eres?</li><li>¿Dónde vives?</li><li>¿Cuántos años tienes?</li><li>¿A qué te dedicas?</li><li>¿Qué idiomas hablas?</li></ul>';
$heading='<h2>Preguntas – Questions</h2>';
foreach (['<hr><section id="questions">'.$heading.$questions.'</section>', '<hr>'.$heading.$questions] as $tail) {
    if (sn_remove_greetings_questions($previous.$tail) !== $previous."\n") exit(1);
}
if (sn_remove_greetings_questions($previous) !== $previous) exit(2);
try { sn_remove_greetings_questions($previous.$heading.$questions.'<p>Keep me</p>'); exit(3); }
catch (RuntimeException $expected) {}
"""
        result = subprocess.run(["php"], input=script, text=True, cwd=ROOT, capture_output=True)
        self.assertEqual(result.returncode, 0, result.stderr)


if __name__ == "__main__":
    unittest.main()
