/* Photo vocabulary: tappable numbers over a picture, with voice and a memory mode.
   Markup and coordinates: docs/content-system/templates/html-posts/photo-words-html-post-template.md */
(function () {
  var speech = window.speechSynthesis && window.SpeechSynthesisUtterance ? window.speechSynthesis : null;

  function spanishVoice() {
    var voices = speech.getVoices().filter(function (voice) { return /^es([-_]|$)/i.test(voice.lang); });
    var american = voices.filter(function (voice) { return /^es[-_](419|MX|US|CO|AR|CL|PE)/i.test(voice.lang); });
    return american[0] || voices[0] || null;
  }

  function speak(text) {
    if (!speech) return;
    var voice = spanishVoice();
    // Some browsers list voices late; only a complete list without Spanish means "stay silent".
    if (!voice && speech.getVoices().length) return;
    var utterance = new SpeechSynthesisUtterance(text.replace(/\s*\/\s*/g, ', '));
    if (voice) utterance.voice = voice;
    utterance.lang = voice ? voice.lang : 'es-MX';
    utterance.rate = 0.9;
    speech.cancel();
    speech.speak(utterance);
  }

  function element(tag, className, text) {
    var node = document.createElement(tag);
    node.className = className;
    if (tag === 'button') node.type = 'button';
    if (text) node.textContent = text;
    return node;
  }

  function setUp(box) {
    var figure = box.querySelector('figure');
    var image = figure && figure.querySelector('img');
    var rows = Array.prototype.slice.call(box.querySelectorAll('ol > li[data-x][data-y]'));
    if (!image || !rows.length) return;

    var stage = element('div', 'sn-photo-stage');
    image.parentNode.insertBefore(stage, image);
    stage.appendChild(image);
    var caption = element('div', 'sn-photo-caption');
    caption.setAttribute('role', 'status');

    // Lessons open with the Spanish covered, so the reader practises before seeing the answers.
    var memory = true;
    var current = null;

    var items = rows.map(function (row, index) {
      var strong = row.querySelector('strong');
      var spanish = (strong || row).textContent.trim();
      var english = strong ? row.textContent.replace(strong.textContent, '').replace(/^[\s–—-]+/, '').trim() : '';
      var item = { number: index + 1, spanish: spanish, english: english, x: Number(row.dataset.x), y: Number(row.dataset.y), seen: false };

      item.spot = element('button', 'sn-photo-spot', String(item.number));
      item.spot.style.left = item.x + '%';
      item.spot.style.top = item.y + '%';
      stage.appendChild(item.spot);

      item.word = element('button', 'sn-photo-word');
      row.textContent = '';
      row.appendChild(item.word);
      item.spot.addEventListener('click', function () { choose(item); });
      // The row already shows the English clue, so one tap uncovers the word.
      item.word.addEventListener('click', function () { item.seen = true; choose(item); });
      return item;
    });
    // Above the picture and sticky, so the word stays in view without covering another number.
    figure.insertBefore(caption, figure.firstChild);

    var bar = element('div', 'sn-photo-bar');
    var toggle = element('button', 'sn-photo-mode');
    var count = element('span', 'sn-photo-count');
    var prompt = element('div', 'sn-photo-prompt');
    prompt.appendChild(element('strong', '', '¿Te acuerdas? – Do you remember?'));
    var hint = element('span', '');
    prompt.appendChild(hint);
    bar.appendChild(prompt);
    bar.appendChild(count);
    bar.appendChild(toggle);
    figure.appendChild(bar);

    function hidden(item) { return memory && !item.seen; }

    function wordInto(target, item) {
      var es = element('strong', 'sn-photo-es', item.spanish);
      es.lang = 'es';
      target.appendChild(es);
      target.appendChild(element('span', 'sn-photo-en', item.english));
    }

    function speaker(tag) {
      var icon = element(tag, 'sn-photo-speaker', speech ? '🔊' : '');
      if (tag === 'span') icon.setAttribute('aria-hidden', 'true');
      return icon;
    }

    function draw() {
      items.forEach(function (item) {
        var covered = hidden(item);
        item.spot.setAttribute('aria-label', covered ? item.number + ': ' + item.english : item.number + ': ' + item.spanish);
        item.spot.classList.toggle('is-current', item === current);
        item.spot.classList.toggle('is-covered', covered);
        item.spot.classList.toggle('is-seen', memory && item.seen);
        item.word.classList.toggle('is-current', item === current);
        item.word.classList.toggle('is-covered', covered);
        item.word.textContent = '';
        if (covered) {
          // The English stays as the clue; the reader recalls the Spanish.
          item.word.appendChild(element('strong', 'sn-photo-es', '¿…?'));
          item.word.appendChild(element('span', 'sn-photo-en', item.english));
          item.word.appendChild(element('span', 'sn-photo-check', 'Ver'));
        } else {
          wordInto(item.word, item);
          item.word.appendChild(speaker('span'));
        }
      });
      hint.textContent = memory ? 'Say each word in Spanish, then tap it to check.' : 'Tap a word to listen, or hide the words and practice.';
      toggle.textContent = memory ? 'Mostrar todo – Show all' : 'Practicar – Hide and practice';
      count.textContent = memory ? items.filter(function (item) { return item.seen; }).length + ' / ' + items.length : '';
    }

    function show(item) {
      caption.textContent = '';
      caption.classList.toggle('is-empty', !item);
      if (!item) {
        caption.textContent = 'Toca un número – Tap a number';
        return;
      }
      caption.appendChild(element('span', 'sn-photo-number', String(item.number)));
      if (hidden(item)) {
        caption.appendChild(element('strong', 'sn-photo-es', '¿…?'));
        caption.appendChild(element('span', 'sn-photo-en', item.english));
        var reveal = element('button', 'sn-photo-reveal', 'Ver – Show');
        reveal.addEventListener('click', function () { choose(item); item.spot.focus({ preventScroll: true }); });
        caption.appendChild(reveal);
      } else {
        wordInto(caption, item);
        var again = speaker('button');
        if (speech) {
          again.setAttribute('aria-label', 'Escuchar otra vez – Listen again');
          again.addEventListener('click', function () { speak(item.spanish); });
          caption.appendChild(again);
        }
      }
    }

    function choose(item) {
      // Memory mode: the first tap asks, the second one uncovers the word.
      if (hidden(item) && current === item) item.seen = true;
      current = item;
      draw();
      show(item);
      if (!hidden(item)) speak(item.spanish);
    }

    function close() {
      current = null;
      draw();
      show(null);
    }

    toggle.addEventListener('click', function () {
      memory = !memory;
      items.forEach(function (item) { item.seen = false; });
      if (speech) speech.cancel();
      close();
    });
    image.addEventListener('click', close);
    box.addEventListener('keydown', function (event) { if (event.key === 'Escape') close(); });

    box.classList.toggle('has-voice', Boolean(speech));
    close();
  }

  if (speech) speech.getVoices();
  document.querySelectorAll('.sn-photo-words').forEach(setUp);
})();
