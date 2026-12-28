# Vocabulary HTML Fragment Template

Output only the lesson body. WordPress owns the title, navigation and layout. Use one divider at most; do not include inline styles, scripts, wrappers or metadata.

Every word group uses the same plain list; the theme turns it into the Spanish/English table. Use `exercise-list` for responsive exercise columns and an even number of items.

```html
<p class="sn-intro">{{intro}}</p>
<hr>
<section class="sn-vocab-section" id="{{category_id}}">
  <h2>{{category_title_es}} – {{category_title_en}}</h2>
  <ul>
    <li><strong>{{El libro}}</strong> – {{The book}}</li>
  </ul>
</section>
<section class="sn-vocab-section" id="common-phrases">
  <h2>Frases comunes – Common phrases</h2>
  <ul><li><strong>{{phrase_es}}</strong> – {{phrase_en}}</li></ul>
</section>
<section class="sn-vocab-grid-exercises" id="exercises">
  <h2>Ejercicios – Exercises</h2>
  <h3>Elegir – Choose</h3>
  <ol class="exercise-list">
    <li><p>{{prompt}}</p><ol type="a"><li>{{option}}</li></ol><details><summary>Respuesta</summary><p>{{answer}}</p></details></li>
  </ol>
  <h3>Traducir – Translate</h3>
  <ol class="exercise-list">
    <li><p>{{prompt}}</p><details><summary>Respuesta</summary><p>{{answer}}</p></details></li>
  </ol>
</section>
```

Common phrases and exercise groups are included only if they serve the objective. Do not add scenes, funny phrases or open questions by default. Follow `docs/content-system/editorial-review.md`.
