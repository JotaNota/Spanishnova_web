/* One rule for every lesson: the explanation right after a table is a note, without editing the lesson. */
(function () {
  var root = document.querySelector('.sn-single-page .sn-post-content');
  if (!root) return;

  // Skip spacers, titles such as "Example:", controls and paragraphs that already have a style.
  function isNote(element) {
    if (!element || element.tagName !== 'P' || element.classList.length) return false;
    var text = element.textContent.replace(/\s+/g, ' ').trim();
    return Boolean(text) && !/:$/.test(text) && !element.querySelector('button, input, select, a');
  }

  root.querySelectorAll('table, .sn-vocab-card, .sn-number-grid').forEach(function (block) {
    if (block.closest('form, .grammar-lesson-question')) return;
    var paragraphs = [];
    var next = block.nextElementSibling;
    while (isNote(next)) {
      paragraphs.push(next);
      next = next.nextElementSibling;
    }
    if (!paragraphs.length) return;
    // Explanations in a row share one box.
    var note = document.createElement('div');
    note.className = 'sn-note';
    block.parentNode.insertBefore(note, paragraphs[0]);
    paragraphs.forEach(function (paragraph) { note.appendChild(paragraph); });
  });
})();
