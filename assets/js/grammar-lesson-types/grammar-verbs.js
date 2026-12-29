// Lesson answers are handled by grammar-lesson.js to avoid duplicate evaluation.
/* Format paired Spanish/English examples without changing their wording. */
function spanishnovaFormatVerbExamples() {
  document.querySelectorAll('.sn-grammar-verb-lesson .grammar-lesson-card').forEach(function (card) {
    if (card.dataset.examplesFormatted === 'true') return;
    const title = card.querySelector('h3');
    const sentences = Array.from(card.querySelectorAll('strong'));
    if (!title || !sentences.length) return;

    const wholeText = card.textContent || '';
    const titleText = title.textContent || '';
    let cursor = wholeText.indexOf(titleText) + titleText.length;
    if (cursor < titleText.length) return;
    const pairs = [];
    for (let i = 0; i < sentences.length; i++) {
      const spanish = sentences[i].textContent || '';
      const start = wholeText.indexOf(spanish, cursor);
      if (start < 0) return;
      const end = start + spanish.length;
      const nextSpanish = sentences[i + 1] ? (sentences[i + 1].textContent || '') : '';
      const nextStart = nextSpanish ? wholeText.indexOf(nextSpanish, end) : wholeText.length;
      if (nextStart < end) return;
      const english = wholeText.slice(end, nextStart).trim().replace(/^[→—–-]\s*/, ''); // The row adds its own dash.
      if (!english) return;
      pairs.push({ spanishNode: sentences[i].cloneNode(true), english: english });
      cursor = nextStart;
    }
    const rows = pairs.map(function (pair) {
      const row = document.createElement('div');
      row.className = 'grammar-lesson-example-row';
      row.appendChild(pair.spanishNode);
      row.appendChild(document.createTextNode(' — '));
      const translation = document.createElement('span');
      translation.className = 'grammar-lesson-example-translation';
      translation.textContent = pair.english;
      row.appendChild(translation);
      return row;
    });
    card.replaceChildren(title, ...rows);
    card.dataset.examplesFormatted = 'true';
  });
}
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', spanishnovaFormatVerbExamples);
} else {
  spanishnovaFormatVerbExamples();
}
