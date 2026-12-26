# Vocabulary HTML Fragment Template

Output only the lesson body. WordPress owns the title, navigation and layout. Use one divider at most; do not include inline styles, scripts, wrappers or metadata.

Use `sn-vocab-grid-list` for long vocabulary lists and `exercise-list` for responsive exercise columns. Use a standard list when it better serves the content.

```html
<p class="sn-intro">{{intro}}</p>
<hr>
<section class="sn-vocab-section" id="{{category_id}}">
  <h2>{{category_title}}</h2>
  <ul class="sn-vocab-grid-list">
    <li><strong>{{term_es}}</strong> – {{term_en}}</li>
  </ul>
</section>
<section class="sn-vocab-section" id="common-phrases">
  <h2>Frases comunes</h2>
  <ul><li><strong>{{phrase_es}}</strong> – {{phrase_en}}</li></ul>
</section>
<section class="sn-vocab-section" id="exercises">
  <h2>Ejercicios</h2>
  <h3>Selección simple</h3>
  <ol class="exercise-list">
    <li><p>{{prompt}}</p><ol type="a"><li>{{option}}</li></ol><details><summary>Respuesta</summary><p>{{answer}}</p></details></li>
  </ol>
  <h3>Traducir</h3>
  <ol class="exercise-list">
    <li><details><summary>{{prompt}}</summary><p>{{answer}}</p></details></li>
  </ol>
</section>
```

Common phrases and exercise groups are included only if they serve the objective. Do not add scenes, funny phrases or open questions by default. Follow `docs/content-system/editorial-review.md`.
