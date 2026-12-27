(function () {
  'use strict';
  const article = document.querySelector('.sn-readings-page .sn-reading-article');
  if (!article) return;
  // Legacy Gutenberg articles have flat headings and lists instead of vocabulary sections.
  for (const heading of article.querySelectorAll('h2,h3')) {
    if (heading.closest('section#vocabulario,section#ideas-clave')) continue;
    const label = heading.textContent.normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
    const kind = /^(vocabulario(?: clave)?|(?:key )?vocabulary)$/.test(label) ? 'glossary'
      : /^(ideas clave|key (?:ideas|points))$/.test(label) ? 'summary' : '';
    const list = heading.nextElementSibling;
    if (!kind || !list || !list.matches('ul,ol')) continue;
    heading.classList.add('sn-reading-note-heading', 'sn-reading-' + kind + '-heading');
    list.classList.add('sn-reading-note-list', 'sn-reading-' + kind + '-list');
  }
})();
