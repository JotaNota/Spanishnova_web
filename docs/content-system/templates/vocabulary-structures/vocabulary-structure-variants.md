# Vocabulary Structure Variants

Use this file to select the pedagogical structure for vocabulary lessons.

The model identifier belongs in the existing `vocabulary_variant` column of `docs/content-system/roadmaps/vocabulary-roadmap.csv`. It is editorial metadata, not a CPT or taxonomy term.

## Model 1 — Basic (`basic`)

Use for simple vocabulary topics such as greetings, numbers, colors, days and months. The reference is the user-revised Greetings and Introductions lesson.

### Markdown skeleton

```md
# Title

Brief English introduction.

## Vocabulario

### Category – English label

- **Spanish word or expression** – English translation

### Another category – English label

- **Spanish word or expression** – English translation

Optional usage note, only when needed.

## Frases comunes

- **Spanish sentence.** – English sentence.

## Ejercicios

### Traducir

1. English prompt.

   Spanish answer.

### Complete these tasks.

- **Category:** Communicative task.

## Preguntas – Questions

1. Spanish question?
```

### Rules

- Group words or expressions by meaning or use.
- Do not impose a fixed number of categories or items.
- Use Spanish–English lists, not vocabulary tables.
- Include usage notes only when they help learners use the vocabulary.
- Common phrases demonstrate vocabulary in context.
- Translation exercises reuse vocabulary and structures introduced in the lesson.
- Communicative tasks ask learners to produce their own expressions or sentences.
- Questions support oral practice.
- Omit the fun phrase and dialogue/scene sections in this model.
- Do not add sections to fill a template.

### HTML structure

- Introduction: `p.sn-intro`.
- Each vocabulary category: `section.sn-vocab-section`, with an H2 and a list.
- Optional usage note between vocabulary and common phrases.
- Common phrases: `section#common-phrases.sn-vocab-section`.
- Exercises: `section#exercises.sn-vocab-section`, with translation answers in `details` and communicative tasks in a list.
- Questions: `section#questions.sn-vocab-section`, with an ordered list.
- Use horizontal dividers after the introduction and before exercises.
- Generate the HTML from Markdown without adding content.
- WordPress owns the post title and taxonomy metadata.

Other vocabulary models remain undefined until approved.
