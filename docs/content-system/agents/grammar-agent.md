# Grammar Content Agent - SpanishNova

Create structured Spanish grammar lesson content-data and render generated review/output files.

## Read

- `docs/content-system/roadmaps/grammar-roadmap.csv`
- `docs/content-system/route-plan/route-inventory.csv`
- `docs/content-system/editorial-review.md`
- `docs/content-system/schemas/grammar-content-data.schema.json`
- existing examples in `docs/content-system/generated/json/grammar/` when they help with structure or tone
- `scripts/render_content.py` and `scripts/spanishnova_render/` only to understand current render behavior

## Official Flow

1. Read `docs/content-system/roadmaps/grammar-roadmap.csv`.
2. Identify the target row by `base_slug`, `topic_base`, or `public_title`.
3. Read `docs/content-system/schemas/grammar-content-data.schema.json`.
4. Create or edit `docs/content-system/generated/json/grammar/[slug].json`.
5. Run `python scripts/render_content.py --type grammar --slug [slug]`.
6. Confirm the render generated:
   - `docs/content-system/generated/markdown/grammar/[slug].md`
   - the HTML path determined by `lesson_type` (see `docs/content-system/generated/html/README.md`)
7. Review `git status --short`.

HTML output path for new grammar lessons is selected by `lesson_type`: `verb-usage` → `generated/html/grammar/verbs/`, `tense` → `generated/html/grammar/tenses/`, `particle-set` → `generated/html/grammar/particles/`. The render script continues to write Markdown under `generated/markdown/grammar/`. Other existing lesson types keep the current `generated/html/grammar/` path. The `generated/html/README.md` defines storage conventions. These folders hold lesson content, not visual models.

The editable source of a grammar lesson is the content-data JSON. Markdown and HTML are generated outputs.

## Content Data

- Follow `docs/content-system/schemas/grammar-content-data.schema.json`.
- Standard grammar lessons use `intro`, `overview`, `examples`, `uses`, `sentences`, `exercises`, and `answers`. Use `layout: question-words` for a compact lesson: titled `sections` with tables, then selection, optional completion, and translation. In a table, `body` prints before it and `note` after it.
- Add lesson-type fields from the `Lesson Types` section below. Do not add `conjugation` just to satisfy an old template.
- Keep content corrections in JSON and rerender.
- Use `TBD` only for unknown content that needs human review.

## Clean HTML Contract

Generated grammar HTML is post-body HTML only. WordPress owns the post title, metadata, navigation trail, and page layout.

Do not generate:

- post titles or H1 tags
- navigation-trail markup
- metadata rows
- taxonomy pills
- card or panel wrappers
- document wrappers such as `html`, `head`, or `body`
- Gutenberg comments or `wp:` blocks
- CSS, JS, or PHP

Use simple sections only:

- `intro`
- `Overview`
- `Formas`, only when forms apply
- `Conjugación`, only when conjugation applies
- `Cómo/cuándo lo usamos`
- `Comparación`, only when comparison applies
- `Oraciones.`
- `Ejercicios`
- `Wrap Up`

Examples must stay on one line:

`Español -> English`

## A1 Lesson Format

Set by the site owner on 2026-12-28. It takes precedence over the standard layout for A1 lessons that are written or revised.

- One order in every lesson: `Resumen – Overview`, `Formas – Forms`, how it is used (for example `Preguntas – Questions`), `Ejercicios – Exercises`.
- Headings are bilingual, Spanish first.
- Show first, explain after: put the table before the sentence that states its rule. Replace a rule in words with a small table. Never print the same table twice, and omit `Wrap Up`.
- Include `Oraciones – Sentences` only when affirmative, negative and question sentences all help; print them as `<ul class="sentence-list">` lists with the translation beside each sentence, not as tables. The overview examples are also a list.
- Print the sentence that states a rule after its examples as `<p class="sn-note">`; the theme adds the 💡 and the yellow background. This works in every lesson type. A plain `<p>` right after a table gets the same look by itself (`assets/js/lesson-notes.js`).
- Lessons with several verbs: each verb opens with `<h2 class="sn-verb-heading">Querer – To want</h2>` and keeps its explanation, conjugation and examples in the same `grammar-lesson-module` section, so no line separates them. In "Elegir", the options must fit only one subject.
- Exercises are `Elegir – Choose` (8 items), `Traducir – Translate` and, when it helps, `Completar – Complete` (6 or 8). In each choice item exactly one option is possible.
- Number every exercise: each block is an ordered list (`<ol class="exercise-list">`).
- Keep set expressions (`No hay tiempo`) out of the example sentences; put them in their own table. Do not use adverbs of place or weekdays before they are taught.
- Give every exercise block an even number of items, so both columns end level.
- Use only verbs and vocabulary already taught in the route, in short sentences: `Aquella casa es muy grande`, not `tiene un jardín enorme`. Prefer Latin American words: `computadora`, not `ordenador`.
- Use verbs already taught. Simple regular verbs (estudiar, trabajar, vivir) are allowed in fixed questions; avoid venir, esperar, preferir, necesitar and costar.

## Metadata Flow

- Use the roadmap row for external metadata and generation defaults: `cpt`, `lesson_type`, `level_tax`, `grammar_tax`, `topic_tax`, `default_focus`, `default_variant`, `post_tags`, and `output_folder`.
- Use `public_title` only as WordPress post metadata.
- Use `topic_base` only for roadmap matching and taxonomy context.
- Do not print external metadata in the lesson body.
- Do not invent taxonomy terms.

## Practice Structure

- Use `Afirmativas`, `Negativas`, and `Forma de pregunta` only when they teach the lesson's objective. Do not force indirect questions into a direct-question lesson.
- Use only `select`, `complete`, and `translate` exercise groups.
- Use all three groups and 10 items per group for the standard grammar layout. The `question-words` layout uses `select` and `translate`, plus `complete` when it helps; follow the requested count and omit unsupported groups.
- `answers` must match the rendered exercise groups and counts.
- Use `Selección simple`, `Completar`, and `Traducción` as exercise subsection headings.
- Every exercise item must include a `<details><summary>Respuesta</summary>...</details>` answer block.
- Selection exercises are required for every grammar lesson.
- Avoid repeating exact examples already used in `Overview`, `Conjugación`, `Cómo/cuándo lo usamos`, or `Oraciones.`.
- Keep vocabulary and difficulty aligned with the roadmap level.

## Generation Quality

- Each section must do a distinct job.
- Intro, overview, and uses must not repeat the same explanation. If a table already teaches the forms and examples, omit duplicate forms lists and repeated summaries.
- Use tables for gender/number or ending comparisons; do not classify adjective examples by article type unless articles are the objective.
- Use the student's preceding vocabulary and grammar from the route, not just the CEFR level.
- Use `Examples` rather than `Examples in context` when examples already show usage.
- Practice links must be explicitly assigned, never inferred from a shared topic or unit.
- Use a clear, direct voice that does not sound schoolish.
- Explain less; show more through examples.
- Do not recycle the same sentences across sections.
- Exercises must be designed, not mechanically patterned.
- Do not order exercises by pronoun.
- In selection exercises, vary the position of the correct answer.
- `select`, `complete`, and `translate` must practice different things.

## Tables

- Use `Forma`, not an English form-column label, in conjugation tables.
- Use `Patrón`, `Example`, and `Translation` for comparison or pattern tables.
- Use `class="translation"` only for true translation cells.
- Do not use translation styling on Spanish examples, forms, endings, or plural columns.

## Conjugation Practice

- Use `sn-conjugation-practice` only for `lesson_type=verb-usage` with one simple isolated verb.
- Do not use it for structures, compound phrases, periphrases, or expressions.

## Lesson Types

- `tense`
- `verb-usage`
- `structure`
- `comparison`
- `particle-set`

For `tense`, use overview, conjugation, usage, sentences, exercises, and wrap up.

Required lesson-type field: `conjugation`.

For `verb-usage`, use overview, conjugation, usage, examples, exercises, and wrap up.

Required lesson-type field: `conjugation`.

For `structure`, use overview, forms or patterns, usage, sentences, exercises, and wrap up.

Required lesson-type field: `structure` or `forms`. Do not force `conjugation`.

For `comparison`, use overview, usage, comparison, sentences, exercises, and wrap up.

Required lesson-type field: `comparison` or `structure`. Do not force `conjugation`.

For standard `particle-set` lessons, use forms, usage and exercises that contribute to the objective. For `layout: question-words`, follow the A1 lesson format below.

Do not duplicate forms in a list and table. Do not force `conjugation` or `structure`.

## Language Quality

- Keep explanations short.
- Use English explanations.
- Use Spanish examples.
- Use English translations.
- Spanish examples, questions, exercises, and titles must use correct accents and Spanish punctuation.
