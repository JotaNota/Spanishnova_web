/* Live search for Explore (Vocabulary, Readings, Conversations). */
(function () {
  'use strict';
  const root = document.getElementById('sn-explore');
  if (!root) return;
  const source = root.querySelector('#sn-explore-data');
  if (!source) return;
  let data;
  try { data = JSON.parse(source.textContent); } catch (error) { return; }

  const input = root.querySelector('#sn-explore-query');
  const clear = root.querySelector('#sn-explore-clear');
  const levelSelect = root.querySelector('#sn-explore-level');
  if (!levelSelect) return;
  const topicsNode = root.querySelector('#sn-explore-topics');
  const topicArea = root.querySelector('#sn-explore-topic-area');
  const resultsNode = root.querySelector('#sn-explore-results');
  const countNode = root.querySelector('#sn-explore-count');
  const resultsTitle = root.querySelector('#sn-explore-results-title');
  const pager = root.querySelector('#sn-explore-pagination');
  const items = data.items || [];
  const topics = data.topics || [];
  const aliases = { 'dormir':'sleep', 'sueno':'sleep', 'trabajo':'work', 'comida':'food', 'viaje':'travel', 'familia':'family' };
  const normalize = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
  const words = text => normalize(text).split(/\s+/).filter(Boolean).map(word => aliases[word] || word);
  const button = (label, className, action) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = className;
    b.textContent = label;
    b.addEventListener('click', action);
    return b;
  };
  const node = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text != null) element.textContent = text;
    return element;
  };

  let topic = null;
  let page = 0;
  function readLocation() {
    const params = new URLSearchParams(window.location.search);
    const slug = params.get('sn_topic') ?? params.get('topic') ?? '';
    topic = topics.find(item => item.slug === slug)?.id ?? null;
    input.value = params.get('sn_search') || '';
    levelSelect.value = params.get('sn_level') ?? '';
    if (levelSelect.selectedIndex < 0) levelSelect.value = '';
    const requestedPage = Number(params.get('sn_page') || '1');
    page = Number.isSafeInteger(requestedPage) && requestedPage > 0 ? requestedPage - 1 : 0;
  }
  function syncLocation(push = false) {
    const url = new URL(window.location.href);
    const slug = topics.find(item => item.id === topic)?.slug;
    url.searchParams.delete('topic');
    for (const [key, value] of [
      ['sn_topic', slug], ['sn_level', levelSelect.value],
      ['sn_search', input.value.trim()], ['sn_page', page ? String(page + 1) : '']
    ]) {
      if (value) url.searchParams.set(key, value);
      else url.searchParams.delete(key);
    }
    if (url.href !== window.location.href) {
      window.history[push ? 'pushState' : 'replaceState'](null, '', url);
    }
  }
  const perPage = 12;
  const indexed = items.map(item => ({
    item,
    title: words(item.title),
    topic: words(item.topicNames.join(' ') + ' ' + item.typeLabel),
    other: words(item.description + ' ' + item.keywords + ' ' + item.level),
  }));
  const relevance = (entry, query) => {
    let score = 0;
    for (const token of query) {
      if (entry.title.some(part => part.startsWith(token))) score += 10;
      else if (entry.topic.some(part => part.startsWith(token))) score += 6;
      else if (entry.other.some(part => part.startsWith(token))) score += 2;
      else return -1;
    }
    return score;
  };
  function changeTopic(id) {
    topic = id;
    page = 0;
    updateTopicSelection();
    render();
    syncLocation(true);
  }
  function updateTopicSelection() {
    for (const chip of topicsNode.querySelectorAll('button')) {
      const active = chip.dataset.topic === (topic === null ? '' : String(topic));
      chip.classList.toggle('is-active', active);
      chip.setAttribute('aria-pressed', String(active));
    }
  }
  function renderTopics() {
    topicsNode.replaceChildren();
    topicArea.hidden = topics.length === 0;
    if (!topics.length) return;
    const appendTopic = (label, id) => {
      const chip = button(label, 'sn-explore-topic' + (topic === id ? ' is-active' : ''), () => changeTopic(id));
      chip.dataset.topic = id === null ? '' : String(id);
      chip.setAttribute('aria-pressed', String(topic === id));
      topicsNode.append(chip);
    };
    appendTopic('All topics', null);
    topics.forEach(item => {
      appendTopic(item.name, item.id);
    });
  }
  function renderCard(item) {
    const link = node('a', 'explore-result explore-result--' + item.type);
    link.href = item.url;
    const meta = node('div','explore-result-meta');
    meta.append(node('span','explore-result-type',item.typeLabel),node('span','explore-result-level',item.level));
    link.append(meta,node('h3','explore-result-title',item.title),node('p','explore-result-description',item.description));
    if (item.topicNames.length) link.append(node('p','explore-result-topics','Topics: ' + item.topicNames.join(', ')));
    link.append(node('span','explore-result-arrow','→'));
    return link;
  }
  function render() {
    const q = input.value.trim();
    const query = words(q);
    clear.hidden = !q;
    const matching = indexed.map(entry => ({ ...entry, score: query.length ? relevance(entry,query) : 0 }))
      .filter(entry => entry.score >= 0 && (topic === null || entry.item.topics.includes(topic)) && (!levelSelect.value || entry.item.levelSlugs.includes(levelSelect.value)))
      .sort((a,b) => query.length ? b.score-a.score : 0);
    const count = matching.length;
    if (page * perPage >= count && page) page = 0;
    resultsTitle.textContent = q ? 'Search results' : (topic === null ? 'Lessons' : topics.find(t => t.id === topic)?.name || 'Lessons');
    countNode.textContent = count + (count === 1 ? ' result' : ' results');
    resultsNode.replaceChildren();
    if (!count) resultsNode.append(node('p','sn-explore-empty','No matches. Try another keyword, topic or level.'));
    matching.slice(page * perPage, (page + 1) * perPage).forEach(entry => resultsNode.append(renderCard(entry.item)));
    pager.replaceChildren();
    if (count > perPage) {
      const prev = button('← Previous','',()=>{page--;render();syncLocation(true)});
      const next = button('Next →','',()=>{page++;render();syncLocation(true)});
      prev.disabled = page === 0;
      next.disabled = (page+1)*perPage >= count;
      pager.append(prev,node('span','',(page+1)+' / '+Math.ceil(count/perPage)),next);
    }
  }
  input.addEventListener('input',()=>{page=0;render();syncLocation()});
  clear.addEventListener('click',()=>{input.value='';page=0;input.focus();render();syncLocation()});
  levelSelect.addEventListener('change',()=>{page=0;render();syncLocation(true)});
  window.addEventListener('popstate',()=>{readLocation();updateTopicSelection();render()});
  readLocation();
  renderTopics();
  render();
})();
