(function () {
  'use strict';
  const tokenInput = document.querySelector('[data-sn-token]');
  if (tokenInput && typeof window.snNewsletterToken === 'string') {
    tokenInput.value = window.snNewsletterToken;
    tokenInput.type = 'hidden';
    const label = document.querySelector('[data-sn-token-label]');
    if (label) label.hidden = true;
    delete window.snNewsletterToken;
  }
  const KEY = 'spanishnova.study.v1';
  const empty = () => ({ lessons: {} });
  function load() {
    try {
      const data = JSON.parse(localStorage.getItem(KEY) || 'null');
      return data && data.lessons && typeof data.lessons === 'object' ? data : empty();
    } catch (_) { return empty(); }
  }
  function persist(data) {
    try { localStorage.setItem(KEY, JSON.stringify(data)); return true; }
    catch (_) { return false; }
  }
  function safeUrl(value) {
    try {
      const url = new URL(value, location.href);
      return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url.href : null;
    } catch (_) { return null; }
  }
  function prune(data) {
    const recentOnly = Object.entries(data.lessons).filter(([, item]) => item && !item.saved && !item.completed)
      .sort((a,b) => (b[1].visited || 0) - (a[1].visited || 0));
    recentOnly.slice(100).forEach(([id]) => delete data.lessons[id]);
    return data;
  }
  const lesson = document.querySelector('[data-sn-lesson]');
  if (lesson) {
    const id = lesson.dataset.id;
    const title = lesson.dataset.title;
    const url = safeUrl(lesson.dataset.url);
    const status = lesson.querySelector('[data-sn-status]');
    const actions = lesson.querySelector('[data-sn-js]');
    actions.hidden = false;
    function update(visit, field) {
      if (!/^\d+$/.test(id) || !url) return false;
      const data = load();
      const record = { ...(data.lessons[id] || {}), title, url };
      if (visit) record.visited = Date.now();
      if (field) record[field] = !record[field];
      data.lessons[id] = record;
      return persist(prune(data));
    }
    function render() {
      const record = load().lessons[id] || {};
      for (const button of lesson.querySelectorAll('[data-sn-action]')) {
        const active = Boolean(record[button.dataset.snAction]);
        button.setAttribute('aria-pressed', String(active));
        button.textContent = button.dataset.snAction === 'saved'
          ? (active ? 'Saved ✓' : 'Save')
          : (active ? 'Completed ✓' : 'Mark complete');
      }
    }
    if (!update(true)) status.textContent = 'Study history is unavailable in this browser.';
    render();
    for (const button of lesson.querySelectorAll('[data-sn-action]')) {
      button.addEventListener('click', () => {
        if (!update(false, button.dataset.snAction)) {
          status.textContent = 'Unable to save changes in this browser.'; return;
        }
        render();
        status.textContent = button.getAttribute('aria-pressed') === 'true' ? 'Saved on this browser.' : 'Removed from your study list.';
      });
    }
    lesson.querySelector('[data-sn-print]').addEventListener('click', () => window.print());
    const share = lesson.querySelector('[data-sn-share]');
    share.addEventListener('click', async () => {
      if (!url) return;
      if (navigator.share) {
        try { await navigator.share({title, url}); return; }
        catch (error) { if (error.name === 'AbortError') return; }
      }
      try {
        if (!navigator.clipboard) throw new Error('Clipboard unavailable');
        await navigator.clipboard.writeText(url);
        status.textContent = 'Lesson link copied.';
      } catch (_) {
        let field = lesson.querySelector('[data-sn-copy-url]');
        if (!field) {
          field = document.createElement('input');
          field.readOnly = true;
          field.setAttribute('aria-label','Lesson link to copy');
          field.setAttribute('data-sn-copy-url','');
          status.after(field);
        }
        field.value = url;
        field.focus(); field.select();
        status.textContent = 'Copy this lesson link.';
      }
    });
    window.addEventListener('storage', e => { if (e.key === KEY) render(); });
  }

  const study = document.querySelector('[data-sn-study]');
  if (study) {
    const status = study.querySelector('[data-sn-study-status]');
    const clear = study.querySelector('[data-sn-clear-study]');
    clear.hidden = false;
    function renderStudy() {
      const data = Object.entries(load().lessons).filter(([id, item]) => /^\d+$/.test(id) && item && safeUrl(item.url))
        .sort((a,b) => (b[1].visited || 0) - (a[1].visited || 0));
      for (const kind of ['saved','completed','recent']) {
        const list = study.querySelector('[data-sn-list="' + kind + '"]');
        const items = (kind === 'recent' ? data.filter(([,v])=>v.visited).slice(0, 30) : data.filter(([,v])=>v[kind]));
        list.replaceChildren();
        const count = study.querySelector('[data-sn-count="' + kind + '"]');
        if (count) count.textContent = '(' + items.length + ')';
        if (!items.length) {
          const li = document.createElement('li'); li.textContent = 'No lessons yet.'; list.append(li);
        }
        items.forEach(([id, item]) => {
          const row = document.createElement('li');
          const link = document.createElement('a'); link.href = safeUrl(item.url); link.textContent = item.title || 'Lesson';
          row.append(link);
          if (kind !== 'recent') {
            const remove = document.createElement('button');
            remove.type = 'button'; remove.textContent = 'Remove';
            remove.setAttribute('aria-label', 'Remove ' + link.textContent + ' from ' + kind);
            remove.addEventListener('click', () => {
              const store = load();
              if (store.lessons[id]) store.lessons[id][kind] = false;
              if (!persist(prune(store))) { status.textContent = 'Unable to save changes.'; return; }
              renderStudy();
            });
            row.append(remove);
          }
          list.append(row);
        });
      }
    }
    renderStudy();
    clear.addEventListener('click', () => {
      if (!window.confirm('Clear your saved, completed and recent lessons in this browser?')) return;
      try { localStorage.removeItem(KEY); renderStudy(); status.textContent = 'Study data cleared.'; }
      catch (_) { status.textContent = 'Unable to clear study data.'; }
    });
    window.addEventListener('storage', e => { if (e.key === KEY) renderStudy(); });
  }
  const test = document.querySelector('[data-sn-level-test]');
  if (test) {
    const result = test.querySelector('[data-sn-test-result]');
    const submit = test.querySelector('[data-sn-test-submit]');
    const groups = Array.from(test.querySelectorAll('[data-level]'));
    const navigation = test.querySelector('[data-sn-test-nav]');
    const progress = test.querySelector('[data-sn-test-progress]');
    const back = test.querySelector('[data-sn-test-back]');
    const next = test.querySelector('[data-sn-test-next]');
    let step = 0;
    test.noValidate = true;
    navigation.hidden = false;
    function displayStep(index, focus = false) {
      step = index;
      groups.forEach((group, i) => { group.hidden = i !== index; });
      progress.textContent = 'Section ' + (index + 1) + ' of ' + groups.length;
      back.hidden = index === 0;
      next.hidden = index === groups.length - 1;
      submit.hidden = index !== groups.length - 1;
      if (focus) {
        groups[index].focus();
        groups[index].scrollIntoView({block:'start'});
      }
    }
    function unanswered(group) {
      return Array.from(group.querySelectorAll('[data-answer]')).find(question => !question.querySelector('input:checked'));
    }
    function validateStep(index) {
      const missing = unanswered(groups[index]);
      if (!missing) return true;
      const input = missing.querySelector('input');
      if (input) { input.focus(); input.reportValidity(); }
      return false;
    }
    back.addEventListener('click', () => { if (step > 0) displayStep(step - 1, true); });
    next.addEventListener('click', () => { if (validateStep(step) && step < groups.length - 1) displayStep(step + 1, true); });
    displayStep(0);
    let urls = {};
    try { urls = JSON.parse(test.querySelector('[data-sn-level-urls]').textContent); } catch (_) {}
    test.addEventListener('submit', event => {
      event.preventDefault();
      if (step < groups.length - 1) {
        if (validateStep(step)) displayStep(step + 1, true);
        return;
      }
      const missingIndex = groups.findIndex(group => unanswered(group));
      if (missingIndex !== -1) {
        displayStep(missingIndex, true);
        validateStep(missingIndex);
        return;
      }
      let correct = 0, total = 0, suggested = null;
      const scores = [];
      for (const group of groups) {
        const questions = Array.from(group.querySelectorAll('[data-answer]'));
        const score = questions.filter(q => q.querySelector('input:checked')?.value === q.dataset.answer).length;
        correct += score; total += questions.length;
        scores.push(group.dataset.level + ': ' + score + '/' + questions.length);
        if (!suggested && score < Math.ceil(questions.length * 0.75)) suggested = group.dataset.level;
      }
      suggested = suggested || 'C2';
      result.querySelector('[data-sn-test-heading]').textContent = 'Suggested starting level: ' + suggested;
      result.querySelector('[data-sn-test-score]').textContent = correct + ' of ' + total + ' correct';
      result.querySelector('[data-sn-test-detail]').textContent = scores.join(' · ');
      const link = result.querySelector('[data-sn-test-link]');
      link.href = safeUrl(urls[suggested]) || link.href;
      groups.forEach(group => { group.hidden = true; });
      navigation.hidden = true;
      result.hidden = false; result.focus(); result.scrollIntoView({block:'nearest'});
    });
    test.addEventListener('reset', () => { result.hidden = true; navigation.hidden = false; displayStep(0, true); });
  }
})();
