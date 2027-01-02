/* Conversations as a phone chat in one column, for every conversation lesson. Dialogues without
   the .sn-conversation-dialogue box are recognised by their speakers and get it here:
   voice per line, translation under each line and "play one of the speakers".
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
    box.querySelectorAll('p').forEach(function (paragraph) {
      var name = paragraph.firstElementChild;
      var translation = paragraph.querySelector('em:last-child');
      if (!name || name.tagName !== 'STRONG' || !/:\s*$/.test(name.textContent)) {
        // A paragraph without a speaker tells the story; its English goes underneath.
        paragraph.classList.add('sn-chat-story');
        if (translation) translation.className = 'sn-chat-translation';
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

      paragraph.className = 'sn-chat-line sn-chat-line--' + (index % 4);
      var avatar = element('span', 'sn-chat-avatar', line.speaker.charAt(0));
      avatar.setAttribute('aria-hidden', 'true');
      paragraph.appendChild(avatar);
      var bubble = element('span', 'sn-chat-bubble');
      bubble.appendChild(element('strong', 'sn-chat-name', line.speaker));
      bubble.appendChild(line.text);
      if (translation) {
        line.translation = element('span', 'sn-chat-translation', translation.textContent.trim());
        line.translation.lang = 'en';
        bubble.appendChild(line.translation);
      }
      line.reveal = element('button', 'sn-chat-reveal', 'Ver mi línea – Show my line');
      line.reveal.addEventListener('click', function () {
        line.open = true;
        draw();
        if (voiced) speak(line.spanish);
      });
      bubble.appendChild(line.reveal);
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
    // Role practice in steps: open it, choose who you are, read what to do.
    var bar = element('div', 'sn-chat-bar');
    var role = '';
    var practising = false;
    var hasTranslations = lines.every(function (line) { return line.translation; });
    var start = element('button', 'sn-chat-start', '🎭 Practicar la conversación – Practice the conversation');
    var panel = element('div', 'sn-chat-panel');
    panel.setAttribute('role', 'group');
    panel.setAttribute('aria-label', 'Elige quién eres – Choose who you are');
    var question = element('strong', 'sn-chat-question', '¿Quién quieres ser? – Who do you want to be?');
    question.tabIndex = -1;
    panel.appendChild(question);
    function play(speaker) {
      role = speaker;
      lines.forEach(function (line) { line.open = line.speaker !== role; });
      draw();
    }
    start.addEventListener('click', function () { practising = true; play(''); question.focus(); });
    var buttons = speakers.map(function (speaker) {
      var button = element('button', 'sn-chat-option', speaker);
      button.addEventListener('click', function () { play(speaker); });
      button.speaker = speaker;
      panel.appendChild(button);
      return button;
    });
    var help = element('p', 'sn-chat-help');
    help.setAttribute('aria-live', 'polite');
    panel.appendChild(help);
    var exit = element('button', 'sn-chat-exit', 'Salir de la práctica – Exit practice');
    exit.addEventListener('click', function () { practising = false; play(''); start.focus(); });
    panel.appendChild(exit);
    if (speakers.length > 1) {
      bar.appendChild(start);
      bar.appendChild(panel);
    }
    if (bar.firstChild) {
      // The story that opens the conversation is read before the buttons.
      var first = box.firstElementChild;
      while (first && first.classList.contains('sn-chat-story')) first = first.nextElementSibling;
      box.insertBefore(bar, first);
    }

    function draw() {
      start.hidden = practising;
      panel.hidden = !practising;
      help.hidden = !role;
      help.textContent = 'You are ' + role + '. ' + (hasTranslations ? 'Your lines are in English: say them in Spanish' : 'Your lines are hidden: say them in Spanish') + ', then tap “Ver mi línea” to check.';
      buttons.forEach(function (button) {
        button.setAttribute('aria-pressed', String(button.speaker === role));
      });
      lines.forEach(function (line) {
        line.text.hidden = !line.open;
        line.reveal.hidden = line.open;
        if (line.listen) line.listen.hidden = !line.open;
      });
    }
    draw();
  }

  function isLine(node) {
    var name = node && node.tagName === 'P' ? node.firstElementChild : null;
    return !!name && name.tagName === 'STRONG' && /:\s*$/.test(name.textContent) &&
      node.textContent.trim().indexOf(name.textContent.trim()) === 0;
  }

  // A paragraph with nothing but italics under a line is that line's English.
  function isLooseTranslation(node) {
    return !!node && node.tagName === 'P' && node.children.length === 1 &&
      node.firstElementChild.tagName === 'EM' && node.textContent.trim() === node.firstElementChild.textContent.trim();
  }

  // Older lessons have the same "<strong>Name:</strong> line" paragraphs without the box: add it.
  function boxDialogue(parent) {
    var lines = Array.prototype.filter.call(parent.children, isLine);
    // One or two "Word:" paragraphs can be a note or an example, not a conversation.
    if (lines.length < 3) return;
    lines.forEach(function (line) {
      var next = line.nextElementSibling;
      if (!isLooseTranslation(next) || line.querySelector('em:last-child')) return;
      line.appendChild(next.firstElementChild);
      next.remove();
    });
    var first = lines[0];
    var last = lines[lines.length - 1];
    if (first.previousElementSibling && first.previousElementSibling.tagName === 'H3') first = first.previousElementSibling;
    var box = element('div', 'sn-conversation-dialogue');
    parent.insertBefore(box, first);
    while (box.nextSibling !== last) box.appendChild(box.nextSibling);
    box.appendChild(last);
  }

  var parents = [];
  document.querySelectorAll('.sn-post-content p').forEach(function (paragraph) {
    if (!isLine(paragraph) || paragraph.closest('.sn-conversation-dialogue, details, li, blockquote')) return;
    if (parents.indexOf(paragraph.parentNode) < 0) parents.push(paragraph.parentNode);
  });
  parents.forEach(boxDialogue);

  document.querySelectorAll('.sn-conversation-dialogue').forEach(setUp);

  // The fixed headings of the format always show their English, also in lessons written without it.
  var headings = {
    'Vocabulario': 'Vocabulario – Vocabulary',
    'Frases útiles': 'Frases útiles – Useful phrases',
    'Conversación': 'Conversación – Conversation',
    'Práctica': 'Práctica – Practice',
    'Traduce': 'Traducir – Translate',
    'Situación': 'Situación – Role-play',
    'Para conversar': 'Para conversar – Let’s talk'
  };
  document.querySelectorAll('.sn-conversation-section h2, .sn-conversation-section h3').forEach(function (heading) {
    var complete = headings[heading.textContent.trim()];
    if (complete && !heading.children.length) heading.textContent = complete;
  });

  // Headings: Spanish large, English smaller beside it.
  document.querySelectorAll('.sn-conversation-section h2, .sn-conversation-section h3').forEach(function (heading) {
    var parts = heading.textContent.split(' – ');
    if (parts.length !== 2 || heading.children.length) return;
    heading.textContent = parts[0];
    heading.appendChild(element('span', 'sn-heading-english', ' – ' + parts[1]));
  });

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
