"""Regression checks for the compact contact page."""
from pathlib import Path
import unittest

ROOT=Path(__file__).resolve().parents[1]

class ContactPageTests(unittest.TestCase):
    def test_contact_copy_and_form(self):
        html=(ROOT/"content/wordpress-pages/contact.html").read_text()
        page=(ROOT/"page.php").read_text()
        php=(ROOT/"inc/contact-page.php").read_text()
        for removed in ["Get in touch", "Questions about classes, lessons or the website? Contact SpanishNova.", "Write to us at:", "Email us or use the contact form."]:
            self.assertNotIn(removed, html+page)
        self.assertIn("mailto:info@spanishnova.com",html)
        self.assertIn("spanishnova_render_contact_content()",page)
        self.assertIn('name="email"',php)
        self.assertIn('name="message"',php)
        self.assertIn("wp_nonce_field('spanishnova_contact'",php)
        self.assertIn("spanishnova_contact_result()",php)
        self.assertIn("admin_post_nopriv_spanishnova_contact_page",php)
        self.assertIn("if (!is_page('contact'))", (ROOT/"footer.php").read_text())
        self.assertIn("spanishnova_render_class_inquiry($sn_inquiry)",page)
