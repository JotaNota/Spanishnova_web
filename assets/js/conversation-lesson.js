/* Conversations as a chat, for every lesson with .sn-conversation-dialogue:
   voice per line, translations on demand and "play one of the speakers".
   Lesson markup: <p><strong>Eva:</strong> Spanish line. <em>English line.</em></p> (the <em> is optional). */
(function () {
  var speech = window.speechSynthesis && window.SpeechSynthesisUtterance ? window.speechSynthesis : null;
  if (speech) speech.getVoices();

  function speak(text) {
    var voices = speech.getVoices();
    var spanish = voices.filter(function (voice) { return /^es([-_]|$)/i.test(voice.lang); });
    var american = spanish.filter(function (voice) { return /^es[-_](419|MX|US|CO|AR|CL|PE)/i.test(voice.lang); });
    var voice = american[0] || spanish[0] || null;
    // Some browsers list voices late; only a complete list without Spanish means "stay silent".
    if (!voice && voices.length) return;
    var utterance = new SpeechSynthesisUtterance(text);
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
    var voiced = speech && !box.classList.contains('sn-chat-silent');
    var speakers = [];
    var lines = [];
    var stories = [];
    var opener = ''; // Whoever opens a scene is on the left; the others answer on the right.
    box.querySelectorAll('p, h3').forEach(function (paragraph) {
      if (paragraph.tagName === 'H3') {
        opener = '';
        return;
      }
      var name = paragraph.firstElementChild;
      var translation = paragraph.querySelector('em:last-child');
      if (!name || name.tagName !== 'STRONG' || !/:\s*$/.test(name.textContent)) {
        // A paragraph without a speaker tells the story; its English follows the same button.
        paragraph.classList.add('sn-chat-story');
        if (translation) {
          translation.className = 'sn-chat-translation';
          stories.push(translation);
        }
        return;
      }
      var line = { box: paragraph, speaker: name.textContent.replace(/:\s*$/, '').trim(), open: true };
      name.remove();
      if (translation) translation.remove();

      line.text = element('span', 'sn-chat-text');
      line.text.lang = 'es';
      while (paragraph.firstChild) line.text.appendChild(paragraph.firstChild);
      line.spanish = line.text.textContent.trim();
      if (speakers.indexOf(line.speaker) < 0) speakers.push(line.speaker);
      var index = speakers.indexOf(line.speaker);
      opener = opener || line.speaker;

      paragraph.className = 'sn-chat-line sn-chat-line--' + (index % 4) + (line.speaker !== opener ? ' is-reply' : '');
      var avatar = element('span', 'sn-chat-avatar', line.speaker.charAt(0));
      avatar.setAttribute('aria-hidden', 'true');
      var bubble = element('span', 'sn-chat-bubble');
      bubble.appendChild(element('strong', 'sn-chat-name', line.speaker));
      bubble.appendChild(line.text);
      if (translation) {
        line.translation = element('span', 'sn-chat-translation', translation.textContent.trim());
        line.translation.lang = 'en';
        bubble.appendChild(line.translation);
      }
      line.reveal = element('button', 'sn-chat-reveal', 'Tu turno: toca para ver – Your turn: tap to check');
      line.reveal.addEventListener('click', function () {
        line.open = true;
        draw();
        if (voiced) speak(line.spanish);
      });
      bubble.appendChild(line.reveal);
      paragraph.appendChild(avatar);
      paragraph.appendChild(bubble);
      if (voiced) {
        line.listen = element('button', 'sn-chat-listen', '🔊');
        line.listen.setAttribute('aria-label', 'Escuchar – Listen: ' + line.spanish);
        line.listen.addEventListener('click', function () { speak(line.spanish); });
        paragraph.appendChild(line.listen);
      }
      lines.push(line);
    });
    if (!lines.length) return;
    box.classList.add('sn-chat');

    var bar = element('div', 'sn-chat-bar');
    var role = '';
    var translated = false;
    var hasTranslations = lines.some(function (line) { return line.translation; });
    var toggle = element('button', 'sn-chat-option');
    if (hasTranslations) {
      toggle.addEventListener('click', function () { translated = !translated; draw(); });
      bar.appendChild(toggle);
    }

    var roles = element('div', 'sn-chat-roles');
    roles.setAttribute('role', 'group');
    roles.setAttribute('aria-label', 'Practica un papel – Play a role');
    roles.appendChild(element('span', 'sn-chat-label', 'Practica un papel – Play a role:'));
    var buttons = [''].concat(speakers).map(function (speaker) {
      var button = element('button', 'sn-chat-option', speaker || 'Leer todo – Read all');
      button.addEventListener('click', function () {
        role = speaker;
        lines.forEach(function (line) { line.open = line.speaker !== role; });
        draw();
      });
      button.speaker = speaker;
      return button;
    });
    buttons.slice(1).concat(buttons[0]).forEach(function (button) { roles.appendChild(button); });
    if (speakers.length > 1) bar.appendChild(roles);
    if (bar.firstChild) box.insertBefore(bar, box.firstChild);

    function draw() {
      toggle.textContent = translated ? 'Ocultar inglés – Hide English' : 'Ver en inglés – Show English';
      toggle.setAttribute('aria-pressed', String(translated));
      buttons.forEach(function (button) {
        button.setAttribute('aria-pressed', String(button.speaker === role));
        if (!button.speaker) button.hidden = !role;
      });
      stories.forEach(function (translation) { translation.hidden = !translated; });
      lines.forEach(function (line) {
        line.text.hidden = !line.open;
        line.reveal.hidden = line.open;
        if (line.listen) line.listen.hidden = !line.open;
        // In the reader's turn, the English is the clue.
        if (line.translation) line.translation.hidden = line.open && !translated;
      });
    }
    draw();
  }

  document.querySelectorAll('.sn-conversation-dialogue').forEach(setUp);

  // Words and phrases: "<strong>Spanish</strong> – English" becomes two lines, without the dash.
  document.querySelectorAll('.sn-conversation-vocab-list > li, #frases-utiles .sn-conversation-list > li').forEach(function (item) {
    var spanish = item.firstElementChild;
    if (!spanish || spanish.tagName !== 'STRONG' || item.firstChild !== spanish) return;
    var english = item.textContent.slice(spanish.textContent.length).replace(/^\s*[–—-]?\s*/, '').trim();
    if (!english) return;
    while (spanish.nextSibling) spanish.nextSibling.remove();
    item.classList.add('sn-word-pair');
    item.appendChild(element('span', 'sn-word-english', english));
  });

  // The useful phrases prepare the conversation, so they always come first.
  var phrases = document.getElementById('frases-utiles');
  var conversation = document.getElementById('conversacion');
  if (phrases && conversation && phrases.parentNode === conversation.parentNode &&
      conversation.compareDocumentPosition(phrases) & Node.DOCUMENT_POSITION_FOLLOWING) {
    conversation.parentNode.insertBefore(phrases, conversation);
  }
})();
