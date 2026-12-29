# Photo Vocabulary HTML Template

A picture with tappable numbers. The theme adds the numbers, the voice, the "¿Te acuerdas?" mode and the two-column list; the lesson only holds the picture and the words.

```html
<div class="sn-photo-words">
<figure><img class="wp-image-{{media_id}}" src="/wp-content/uploads/{{path}}" alt="{{what the picture shows}}" width="{{width}}" height="{{height}}" /></figure>
<ol>
<li data-x="18.0" data-y="47.1"><strong>La lámpara</strong> – The lamp</li>
</ol>
</div>
```

- End the lesson title with "with audio" and open the lesson with: `🔊 <strong>Listen and learn:</strong> tap the numbers in the picture to hear each word.`
- `data-x` and `data-y` are the centre of the thing, as a percentage of the picture's width and height from its top left corner.
- Keep points at least 7% of the width apart, so they can be tapped on a phone.
- Use 10 to 16 words, article and capital letter in both languages. The list order is the numbering.
- Keep `<figure>` and each `<li>` on one line, so WordPress adds no breaks.
- It works in any lesson type; the theme loads its files only where `sn-photo-words` appears.

## New Lesson

Save the picture in `docs/content-system/media/`, write `{{image_id}}` and `{{image_url}}` in the HTML, and add the lesson to `scripts/spanishnova_upload/editorial_revisions.json` with `create` (title, level, image, image_alt) and no `wp_post_id`. `python scripts/apply_lesson_revision.py <slug>` creates and publishes it in the local WordPress with its featured picture. Run again, it revises the same lesson.
