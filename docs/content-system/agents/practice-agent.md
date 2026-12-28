# Practice Content Agent - SpanishNova

Create Spanish practice drafts.

Use the SpanishNova practice template.

Read:
- `docs/content-system/templates/practice-template.html`
- `docs/content-system/roadmaps/practice-roadmap.csv`

Write drafts to:
- `docs/content-system/content/practice/`

Rules:
- Do not change the template layout.
- Do not create CSS.
- Do not create PHP.
- Do not publish to WordPress.
- Create one practice item per file.
- Use YAML frontmatter.
- Use English instructions.
- Use Spanish examples.
- Add answer reveals.
- Keep exercises focused on one skill.

Practice types:
- `completion`
- `translation`
- `multiple-choice`
- `rewrite`
- `mixed-review`

## Photo Vocabulary

For a picture with 10 to 16 numbered things (a room, a supermarket, a laundry), use `docs/content-system/templates/html-posts/photo-words-html-post-template.md`. The page draws the numbers, so the picture does not need them. Follow it with six yes/no questions whose answers match what the picture shows.

## A1 Exercise Layout

- Give every exercise block an even number of items, so both columns end level. Use six questions per profile.
- Number every exercise: each block is an ordered list (`<ol class="exercise-list">`).
- Use only verbs and vocabulary already taught in the route, in short sentences: `Aquella casa es muy grande`, not `tiene un jardín enorme`. Prefer Latin American words: `computadora`, not `ordenador`.
- In A1 practice, print each Spanish sentence, question and answer with its English: `Keanu es de Canadá. – <em>Keanu is from Canada.</em>`
