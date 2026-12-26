"""Regression coverage for the scoped correction of the existing adjectives lesson."""
import json
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class AdjectivesRevisionTests(unittest.TestCase):
    def test_only_the_existing_grammar_post_is_selected(self):
        revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text())
        self.assertEqual(revisions["adjectives-descriptions"], {
            "cpt": "grammar", "wp_post_id": 8625, "wp_slug": "adjectives-descriptions", "transform": "a1-noun-phrases",
            "expected_title": "🧩 Adjectives: Physical descriptions",
            "new_title": "🧩 Adjectives in Spanish",
            "html": "docs/content-system/generated/html/grammar/adjectives-descriptions.html",
        })

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_preserves_unrelated_lesson_content_and_translation(self):
        script = r"""<?php
if (!class_exists('DOMDocument')) { exit(77); }
require 'scripts/spanishnova_upload/adjectives_revision.php';
$fixture = <<<'HTML'
<p>Original introduction is retained.</p>
<h3>-o / -a / -os / -as</h3>
<ul><li>un gato negro → una gata negra — a black male cat → a black female cat</li><li>los gatos negros → las gatas negras — the black male cats → the black female cats</li></ul>
<h3>Adjectives ending in -e</h3>
<ul><li>un libro interesante → una historia interesante — an interesting book → an interesting story</li><li>unos libros interesantes → unas historias interesantes — some interesting books → some interesting stories</li></ul>
<h3>Adjectives ending in a consonant</h3>
<p>un ejercicio fácil → unos ejercicios fáciles — an easy exercise → some easy exercises</p>
<h2>Examples in context</h2>
<h3>Definite articles: el, la, los, las</h3><ul><li>el libro rojo</li></ul>
<h3>Indefinite articles: un, una, unos, unas</h3><ul><li>un gato pequeño</li></ul>
<h3>Adjectives with the same masculine and feminine form</h3><ul><li>una película interesante</li></ul>
<h3>Translation and agreement practice</h3>
<p>Write the Spanish phrase or complete the transformation, then reveal the answer. Check the article, noun and adjective together.</p>
<ol><li><details><summary>Original translation</summary><p>Original answer</p></details></li></ol>
HTML;
$actual = sn_apply_adjectives_revision($fixture);
if (substr_count($actual, '<table>') !== 3) exit(1);
foreach (['Original introduction is retained.', 'Original translation', 'Original answer', 'el libro rojo', 'un gato pequeño', 'una pel'] as $kept) if (strpos($actual, $kept) === false) exit(2);
foreach (['Definite articles:', 'Indefinite articles:', 'Translation and agreement practice', 'Write the Spanish phrase', 'Examples in context'] as $removed) if (strpos($actual, $removed) !== false) exit(3);
if (strpos($actual, 'Choose the correct adjective') >= strpos($actual, '>Translation<')) exit(4);
if (sn_apply_adjectives_revision($actual) !== $actual) exit(5);
try { sn_apply_adjectives_revision(str_replace('a black male cat', 'a different example', $fixture)); exit(6); }
catch (RuntimeException $expected) {}
"""
        result = subprocess.run(["php"], input=script, text=True, cwd=ROOT, capture_output=True)
        if result.returncode == 77:
            self.skipTest("PHP DOM extension unavailable")
        self.assertEqual(result.returncode, 0, result.stderr)


if __name__ == "__main__":
    unittest.main()
