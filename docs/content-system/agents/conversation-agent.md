# Conversation Content Agent - SpanishNova

Create Spanish conversation lesson source files and clean HTML fragments.

## Read

- `docs/content-system/roadmaps/conversation-roadmap.csv`
- `docs/content-system/templates/conversation-structures/conversation-structure-variants.md`
- `docs/content-system/templates/markdown-posts/conversation-markdown-post-template.md`
- `docs/content-system/templates/html-posts/conversation-html-post-template.md`
- `docs/content-system/roadmaps/content-pilot.md` only when the user explicitly selects an item from the manual queue.

Do not read:
- `docs/content-system/templates/html-references/`

## Official Flow

1. Consult `docs/content-system/roadmaps/conversation-roadmap.csv` for editorial metadata and `default_variant`.
2. Read the matching variant in `docs/content-system/templates/conversation-structures/conversation-structure-variants.md`.
3. Generate Markdown source using `docs/content-system/templates/markdown-posts/conversation-markdown-post-template.md`.
4. Save Markdown source in `docs/content-system/generated/markdown/conversations/`.
5. Read the generated Markdown source.
6. Generate a clean HTML fragment using `docs/content-system/templates/html-posts/conversation-html-post-template.md`.
7. Save the HTML fragment in `docs/content-system/generated/html/conversations/`.

The HTML output is a fragment ready to paste or import as the body content of a `conversations` post.

## Markdown Source

- Markdown is the editable source format.
- Markdown source must be preserved.
- Do not use YAML frontmatter.
- Do not use internal HTML comments.
- Do not include internal metadata inside the lesson body.
- Start the file with the H1 title.
- Keep metadata in `conversation-roadmap.csv`, content logs, PR notes, or publishing checklists, not in the lesson body.

## HTML Fragment

- Generate HTML fragments only, not complete HTML documents.
- Do not generate Gutenberg.
- Do not generate `wp:` blocks.
- Do not create CSS.
- Do not create JS.
- Do not create PHP.
- Do not publish to WordPress.
- Do not include `<!DOCTYPE html>`, `<html>`, `<head>`, or `<body>`.
- Use the HTML fragment template as the structural target.

## Metadata Flow

- Match the user request to `base_slug` or `public_title` in `conversation-roadmap.csv`.
- Use the roadmap row for external metadata: `cpt`, `level_tax`, `grammar_tax`, `topic_tax`, `post_tags`, and `output_folder`.
- Use `public_title` as the visible generated title.
- Use `default_variant` to select the matching structure in `conversation-structure-variants.md`.
- Do not print `default_variant` in the lesson body.
- Do not print external metadata in the lesson body.
- Keep the conversation inside the selected topic and variant.
- Build the Markdown filename as `output_folder + base_slug + .md`.
- Build the HTML filename by mirroring `base_slug` in `docs/content-system/generated/html/conversations/`.
- Do not include level labels in titles.
- Keep level information in `level_tax`, not in the visible title.
- Do not turn `default_variant` into `grammar_tax` or `topic_tax`.
- Do not invent taxonomy terms. Use `post_tags` for non-official categories or specific labels.

## Site owner's rules (2026-12-29)

These rules take precedence over the variants and the template.

- Order: `Vocabulario – Vocabulary`, `Frases útiles – Useful phrases`, `Conversación – Conversation`, `Práctica – Practice`, `Situación – Role-play`, `Para conversar – Let’s talk`. Every heading is bilingual, Spanish first.
- The theme turns `.sn-conversation-dialogue` into a phone chat with everybody on the same side (initial in a circle, bubble, English underneath), with role practice and, in older lessons, voice (`assets/js/conversation-lesson.js`). Write each line as `<p><strong>Eva:</strong> Spanish line. <em>English line.</em></p>`; the `<em>` gives the translation button and the clue in the role practice. A `<p>` without a speaker is narration and gets its own box; it goes before the `<h3>` of the scene it introduces. New conversations carry no audio buttons until Jp asks for them: write the dialogue as `<div class="sn-conversation-dialogue sn-chat-silent">`.
- The theme shows each `<li><strong>Spanish</strong> – English</li>` of the vocabulary and useful phrases in two lines, Spanish large and English small underneath, as a plain list without cards or lines (`assets/css/conversation-lesson.css`).
- Keep the vocabulary and phrase lists short (about 6 words and 4 phrases) and only with what the level needs; other new words may appear in the conversation with its translation, without entering the lists.
- Vocabulary holds only words the student has not met in earlier lessons of the route, with capital letter and article in both languages.
- Use only structures already taught at that point of the route.
- `Traducir – Translate` has 8 items; `Para conversar` has about 5 specific questions.

## Content Structure

- Use the selected variant as the editorial structure.
- Use the Markdown template as the editable source pattern.
- Create one conversation per file.
- Use natural Spanish.
- Use clear speaker labels.
- Add useful vocabulary.
- Add common phrases.
- Add translation practice.
- Add roleplay prompts.
- Add discussion questions.
- Avoid robotic dialogue.
