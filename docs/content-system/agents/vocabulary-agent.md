# Vocabulary Content Agent - SpanishNova

Create Spanish vocabulary lesson source files and clean HTML fragments.

## Read

- `docs/content-system/roadmaps/vocabulary-roadmap.csv`
- `docs/content-system/route-plan/route-inventory.csv`
- `docs/content-system/editorial-review.md`
- `docs/content-system/templates/markdown-posts/vocabulary-markdown-post-template.md`
- `docs/content-system/templates/html-posts/vocabulary-html-post-template.md`
- `docs/content-system/roadmaps/content-pilot.md` only when the user explicitly selects an item from the manual queue.

Do not read:
- `docs/content-system/templates/html-references/`

## Official Flow

1. Consult `docs/content-system/roadmaps/vocabulary-roadmap.csv` for editorial metadata.
2. Generate Markdown source using `docs/content-system/templates/markdown-posts/vocabulary-markdown-post-template.md`.
3. Save Markdown source in `docs/content-system/generated/markdown/vocabulary/`.
4. Read the generated Markdown source.
5. Generate a clean HTML fragment using `docs/content-system/templates/html-posts/vocabulary-html-post-template.md`.
6. Save the HTML fragment in `docs/content-system/generated/html/vocabulary/`.

The HTML output is a fragment ready to paste or import as the body content of a `vocabulary` post.

## Markdown Source

- Markdown is the editable source format.
- Markdown source must be preserved.
- Do not use YAML frontmatter.
- Do not use internal HTML comments.
- Do not include internal metadata inside the lesson body.
- Start the file with the H1 title.
- Keep metadata in `vocabulary-roadmap.csv`, content logs, PR notes, or publishing checklists, not in the lesson body.

## HTML Fragment

- Generate HTML fragments only, not complete HTML documents.
- Do not generate Gutenberg.
- Do not generate `wp:` blocks.
- Do not create CSS.
- Do not create JS.
- Do not create PHP.
- Do not publish to WordPress.
- Do not include `<!DOCTYPE html>`, `<html>`, `<head>`, or `<body>`.
- Do not include `sn-breadcrumb`, `sn-meta-row`, or `sn-pill`.
- WordPress renders navigation and the page layout. Do not add layout wrappers around the body.
- Use one divider at most. Group terms with semantic sections and lists.
- One visual standard for every vocabulary lesson: each word group is an `h2` followed directly by a plain `<ul>` of `<li><strong>español</strong> – English</li>`. The theme turns it into the Spanish/English table. Do not use `sn-vocab-grid-list`, arrows, `h3` word groups or a lesson-specific design. For a list of 10 or more short words, `<ul class="sn-vocab-two-columns">` shows two pairs per row and avoids empty space.
- In the word tables start with a capital letter and give nouns their article in both languages: `El libro` – `The book`.
- Use `exercise-list` inside a section with class `sn-vocab-grid-exercises` for exercises; the theme handles responsive columns.
- A lesson may add something extra only when its content needs it, as the country and nationality pairs do.
- Headings and subheadings are bilingual, Spanish first: `Frases comunes – Common phrases`.
- Use the HTML fragment template as the structural target.

## Metadata Flow

- Match the user request to `base_slug` or `public_title` in `vocabulary-roadmap.csv`.
- Use the roadmap row for external metadata: `cpt`, `level_tax`, `grammar_tax`, `topic_tax`, `post_tags`, and `output_folder`.
- Use `public_title` as the visible generated title.
- Use `vocabulary_variant` as an optional editorial structure variant when it is present.
- Do not print external metadata or `vocabulary_variant` in the lesson body.
- Build the Markdown filename as `output_folder + base_slug + .md`.
- Build the HTML filename by mirroring `base_slug` in `docs/content-system/generated/html/vocabulary/`.
- Do not include level labels in titles.
- Keep level information in `level_tax`, not in the visible title.
- Do not turn `vocabulary_variant` into `grammar_tax` or `topic_tax`.
- Do not invent taxonomy terms. Use `post_tags` for non-official categories or specific labels.

## Content Structure

- Teach vocabulary within the objective and in the order of the active route. Read the prerequisites before drafting.
- Group terms by meaning; use Spanish and English pairs. Do not repeat the list in a second forms section.
- Common phrases are optional. Include only useful phrases using taught structures, or clearly translated fixed expressions for recognition. Do not test grammar that appears later in the roadmap.
- Use simple selection and translation of words or phrases already presented. The question must have one correct answer; rotate its position.
- An exercise practises only what its heading says. "Elegir – Choose" is a sentence with one gap and three options, never conjugating a verb in a vocabulary lesson.
- Choosing between translations is a separate exercise with its own heading, "Elegir la traducción – Choose the translation". It is on trial in Feelings and states.
- Exactly one option may be possible, decided by gender and number: `Ella es ___` with profesor / abogado / dentista. Check every option in the sentence; if two fit, change them.
- Give every exercise block an even number of items, so both columns end level.
- Number every exercise: each block is an ordered list (`<ol class="exercise-list">`).
- Use only verbs and vocabulary already taught in the route, in short sentences: `Aquella casa es muy grande`, not `tiene un jardín enorme`. Prefer Latin American words: `computadora`, not `ordenador`.
- In A1, write the subject pronoun in sentences, except in questions.
- Do not add a funny phrase, dialogue, scenes, open questions, or a category activity by default. Move communicative production to Practice and dialogues to Conversation or Reading.
- Use 10 selection and 8 translation items for introductory word-list lessons unless the brief specifies otherwise.
- End after the relevant exercises. Do not add a summary that repeats the vocabulary.
- Check Spanish punctuation, accents, encoding, and answer keys against the final HTML.
