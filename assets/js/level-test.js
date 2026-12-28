/* Adaptive placement test. Data comes from inc/level-test.php. */
(function () {
  'use strict';
  const app = document.querySelector('[data-sn-level-test]');
  if (!app) return;
  let data;
  try { data = JSON.parse(document.querySelector('[data-sn-level-test-data]').textContent); } catch (_) { return; }
  const levels = data.levels || [];
  if (!levels.length) return;

  const KEY = 'sn_level_test_v1';
  const byCode = Object.fromEntries(levels.map(level => [level.code, level]));
  const codes = levels.map(level => level.code);
  const accents = {'á':'a','é':'e','í':'i','ó':'o','ú':'u','ü':'u'};
  const normalize = value => String(value).normalize('NFC').toLowerCase().trim().replace(/\s+/g, ' ')
    .replace(/[.!¡¿?]/g, '').replace(/[áéíóúü]/g, letter => accents[letter]);

  /* Scoring */
  function isRight(question, answer) {
    if (answer === null || answer === undefined || answer === '') return false;
    if (question.type === 'choose') return answer === 0;
    if (question.type === 'write') return question.answers.some(item => normalize(item) === normalize(answer));
    if (question.type === 'order') return answer.map(i => question.words[i]).join(' ') === question.words.join(' ');
    return answer === question.wrong;
  }
  const errors = (code, answers) => byCode[code].questions.filter((question, i) => !isRight(question, answers[code][i]));
  const passed = (code, answers) => errors(code, answers).length <= 1;
  // One level up after passing, one down otherwise. Stop once that neighbour has been tested.
  function nextLevel(code, answers) {
    const next = codes[codes.indexOf(code) + (passed(code, answers) ? 1 : -1)];
    return next && !answers[next] ? next : null;
  }
  // Start at the first level not mastered, in the first module with a wrong answer.
  function placement(answers) {
    const done = codes.filter(code => answers[code]);
    const code = done.find(item => !passed(item, answers)) || done[done.length - 1];
    const numbers = errors(code, answers).map(question => question.module).filter(Boolean);
    const number = numbers.length ? Math.min(...numbers) : 0;
    return {code, module: byCode[code].modules.find(module => module.number === number) || null};
  }

  /* Page helpers */
  function el(tag, props = {}, ...children) {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(props)) {
      if (key === 'class') node.className = value;
      else if (key === 'text') node.textContent = value;
      else if (key === 'click') node.addEventListener('click', value);
      else node.setAttribute(key, value);
    }
    node.append(...children.filter(Boolean));
    return node;
  }
  const button = (cls, text, click, props = {}) => el('button', {type: 'button', class: cls, text, click, ...props});
  const spanish = (tag, text, cls = '') => el(tag, {lang: 'es', text, ...(cls ? {class: cls} : {})});
  // Stable order for a question, so going back shows it as it was.
  function shuffled(count, text) {
    let seed = [...text].reduce((total, char) => total + char.charCodeAt(0), 7);
    const order = Array.from({length: count}, (_, i) => i);
    for (let i = count - 1; i > 0; i--) {
      seed = (seed * 9301 + 49297) % 233280;
      const j = Math.floor(seed / 233280 * (i + 1));
      [order[i], order[j]] = [order[j], order[i]];
    }
    return order;
  }

  const fresh = () => ({view: 'intro', code: '', index: 0, part: 1, answers: {}});
  let state = fresh();
  function save() { try { sessionStorage.setItem(KEY, JSON.stringify(state)); } catch (_) {} }
  function show(view, focus) {
    app.replaceChildren(...view());
    save();
    if (focus) {
      app.focus({preventScroll: true});
      app.scrollIntoView({block: 'start'});
    }
  }
  const render = focus => show({intro, question, result}[state.view], focus);

  function intro() {
    const starts = [
      ['A1', 'Very little', 'I know a few words or phrases.'],
      ['A2', 'The basics', 'I can talk about my routine and what I like.'],
      ['B1', 'I can have a conversation', 'I can talk about the past and the future.'],
      ['B2', 'I’m comfortable in Spanish', 'I can explain opinions and discuss most topics.']
    ].filter(item => byCode[item[0]]);
    return [
      el('h2', {text: 'How much Spanish do you know?'}),
      el('div', {class: 'sn-lt-options'}, ...starts.map(([code, title, detail]) => {
        const option = button('sn-lt-option', '', () => {
          state = {view: 'question', code, index: 0, part: 1, answers: {[code]: []}};
          render(true);
        }, {'data-start': code});
        option.append(el('b', {text: title}), el('small', {text: detail}));
        return option;
      }))
    ];
  }

  function advance() {
    if (state.index < byCode[state.code].questions.length - 1) state.index++;
    else {
      const next = nextLevel(state.code, state.answers);
      if (next) Object.assign(state, {code: next, index: 0, part: state.part + 1, answers: {...state.answers, [next]: []}});
      else state.view = 'result';
    }
    render(true);
  }

  function question() {
    const list = byCode[state.code].questions;
    const item = list[state.index];
    const answers = state.answers[state.code];
    const at = state.index;
    const next = button('sn-lt-go', 'Continue', advance);
    const ready = () => {
      const answer = answers[at];
      next.disabled = answer === undefined || answer === null || answer === '' ||
        (item.type === 'order' && answer.length < item.words.length);
    };
    const set = answer => { answers[at] = answer; save(); ready(); };
    const body = [];

    if (item.type === 'choose' || item.type === 'mistake') {
      const texts = item.type === 'choose' ? item.options : item.parts;
      const order = item.type === 'choose' ? shuffled(texts.length, item.lesson + at) : texts.map((_, i) => i);
      const buttons = order.map(i => button('sn-lt-option', texts[i], () => { set(i); mark(); }, {'data-option': i}));
      const mark = () => buttons.forEach((node, k) => node.setAttribute('aria-pressed', String(answers[at] === order[k])));
      if (item.type === 'choose') body.push(spanish('p', item.prompt, 'sn-lt-prompt'));
      body.push(el('div', {class: item.type === 'choose' ? 'sn-lt-options' : 'sn-lt-words', lang: 'es'}, ...buttons));
      mark();
    } else if (item.type === 'write') {
      const input = el('input', {type: 'text', id: 'sn-lt-answer', lang: 'es', 'aria-label': 'Your answer',
        autocomplete: 'off', autocapitalize: 'off', autocorrect: 'off', spellcheck: 'false'});
      input.value = answers[at] || '';
      input.addEventListener('input', () => set(input.value.trim()));
      input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing && !next.disabled) { event.preventDefault(); advance(); }
      });
      const keys = [...'áéíóúñ'].map(letter => button('', letter, () => {
        input.setRangeText(letter, input.selectionStart, input.selectionEnd, 'end');
        set(input.value.trim());
        input.focus();
      }));
      body.push(spanish('p', item.prompt, 'sn-lt-prompt'), input,
        el('div', {class: 'sn-lt-keys', role: 'group', 'aria-label': 'Accented letters'}, ...keys));
    } else {
      const line = el('div', {class: 'sn-lt-words sn-lt-line', lang: 'es'});
      const pool = el('div', {class: 'sn-lt-words', lang: 'es'});
      const order = shuffled(item.words.length, item.lesson + at);
      const paint = () => {
        const chosen = answers[at] || [];
        line.replaceChildren(spanish('b', item.prompt), ...chosen.map(i => button('sn-lt-option', item.words[i], () => {
          set(chosen.filter(k => k !== i)); paint();
        }, {'aria-label': 'Remove ' + item.words[i]})));
        pool.replaceChildren(...order.filter(i => !chosen.includes(i)).map(i => button('sn-lt-option', item.words[i], () => {
          set([...chosen, i]); paint();
          (pool.querySelector('button') || next).focus();
        })));
      };
      paint();
      body.push(line, pool);
    }
    ready();

    const tasks = {choose: 'Choose the best answer.', write: 'Write the missing verb.',
      order: 'Put the words in order.', mistake: 'Tap the part with a mistake.'};
    return [
      el('div', {class: 'sn-lt-bar', 'aria-hidden': 'true'}, ...list.map((_, i) => el('i', i <= at ? {class: 'is-on'} : {}))),
      el('p', {class: 'sn-lt-muted', text: `Part ${state.part}, question ${at + 1} of ${list.length}`}),
      el('p', {class: 'sn-lt-task', text: tasks[item.type]}),
      item.text ? spanish('p', item.text, 'sn-lt-text') : null,
      ...body,
      el('div', {class: 'sn-lt-nav'}, next,
        button('sn-lt-plain', 'I don’t know', () => { answers[at] = null; advance(); }),
        at ? button('sn-lt-plain', 'Previous', () => { state.index--; render(true); }) : null)
    ].filter(Boolean);
  }

  function answerText(item, answer) {
    if (answer === null || answer === undefined || answer === '' || (Array.isArray(answer) && !answer.length)) return 'No answer';
    if (item.type === 'choose') return item.options[answer];
    if (item.type === 'order') return item.prompt + ' ' + answer.map(i => item.words[i]).join(' ');
    return item.type === 'mistake' ? item.parts[answer] : answer;
  }
  function solution(item) {
    if (item.type === 'choose') return item.options[0];
    if (item.type === 'write') return item.answers[0];
    if (item.type === 'order') return item.prompt + ' ' + item.words.join(' ') + '.';
    return item.parts[item.wrong] + ' → ' + item.correction;
  }
  function result() {
    const {code, module} = placement(state.answers);
    const level = byCode[code];
    const done = codes.filter(item => state.answers[item]);
    const missed = done.flatMap(item => byCode[item].questions
      .map((entry, i) => ({code: item, entry, answer: state.answers[item][i]}))
      .filter(row => !isRight(row.entry, row.answer)));
    const target = (module && module.url) || level.url;
    const advice = module ? `Start with module ${module.number}: ${module.name}.`
      : `You did very well. Choose any ${code} module that interests you.`;
    const view = [
      el('div', {class: 'sn-lt-result'}, el('strong', {text: code}),
        el('div', {}, el('h2', {text: level.name}), el('p', {text: advice}),
          target ? null : el('p', {text: 'Lessons for this level are coming soon. You can explore the other levels.'}))),
      el('div', {class: 'sn-lt-nav'},
        el('a', {class: 'sn-lt-go', href: target || data.home,
          text: module && module.url ? 'Go to my first lesson' : target ? 'See my level' : 'See all levels'}),
        button('sn-lt-plain', 'Try again', () => { state = fresh(); render(true); })),
      el('h2', {text: 'Your answers by level'}),
      ...done.map(item => {
        const total = byCode[item].questions.length;
        const right = total - errors(item, state.answers).length;
        const fill = el('i');
        fill.style.width = right / total * 100 + '%';
        return el('div', {class: 'sn-lt-score'}, el('b', {text: item}),
          el('span', {'aria-hidden': 'true'}, fill), el('span', {text: `${right} of ${total}`}));
      })
    ];
    if (missed.length) {
      view.push(el('h2', {text: 'What to review'}), el('ul', {class: 'sn-lt-review'}, ...missed.map(({code: from, entry, answer}) => {
        const title = entry.type === 'mistake' ? entry.parts.join(' ') : entry.type === 'order' ? '' : entry.prompt;
        const given = answerText(entry, answer);
        return el('li', {},
          entry.text ? spanish('p', entry.text, 'sn-lt-muted') : null,
          title ? el('p', {}, spanish('b', title)) : el('p', {}, el('b', {text: 'Put the words in order'})),
          el('p', {}, 'You: ', given === 'No answer' ? given : spanish('span', given)),
          el('p', {}, 'Correct: ', spanish('b', solution(entry))),
          el('p', {text: entry.why}),
          el('p', {}, from + ' lesson: ', entry.url ? el('a', {href: entry.url, text: entry.lesson}) : entry.lesson));
      })));
    }
    return view;
  }

  // Coming back from a lesson in the same tab keeps the result.
  try {
    const saved = JSON.parse(sessionStorage.getItem(KEY));
    if (saved && ['question', 'result'].includes(saved.view) && byCode[saved.code]) state = saved;
  } catch (_) {}
  try { render(false); } catch (_) { state = fresh(); render(false); }
})();
