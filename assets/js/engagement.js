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
  // Account synchronization remains disabled unless explicitly enabled server-side.
  const account=window.snStudyAccount||null;let remote=account?.initial||{lessons:{}};
  const DIRECTORY_KEY = 'spanishnova.lesson-directory.v3';
  const DIRECTORY_TTL = 60 * 1000;
  let directory=null,directoryPromise=null,directoryError=false,directoryFetchedAt=0;
  let refreshStudy=()=>{};
  async function accountUpdate(kind,id,value,items){
    try{const body=new URLSearchParams({action:'sn_study_update',nonce:account.nonce,kind,id:String(id||''),value:value?'1':'0'});
    if(items)body.set('items',JSON.stringify(items));
    const response=await fetch(account.endpoint,{method:'POST',body,credentials:'same-origin'});const result=await response.json();
    if(!response.ok||!result.success)return false;remote=result.data;refreshProgress();return true;}catch(_){return false;}
  }
  const empty = () => ({ lessons: {} });
  function load() {
    if(account)return remote;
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
    if (typeof value !== 'string' || !value.trim()) return null;
    try {
      const url = new URL(value, location.href);
      return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url.href : null;
    } catch (_) { return null; }
  }
  // Older local records can contain WordPress-escaped titles. Decode as text only.
  function storedTitle(value) {
    if (typeof value !== 'string') return '';
    const entities = {amp:'&',quot:'"',apos:"'",lt:'<',gt:'>',nbsp:' ',ndash:'–',mdash:'—',rsquo:'’',lsquo:'‘',rdquo:'”',ldquo:'“',hellip:'…'};
    return value.replace(/&(#x[0-9a-f]+|#[0-9]+|[a-z]+);/gi,(match, key)=>{
      if(key[0]!=='#')return Object.prototype.hasOwnProperty.call(entities,key)?entities[key]:match;
      const cp=key[1].toLowerCase()==='x'?parseInt(key.slice(2),16):Number(key.slice(1));
      return cp>0&&cp<=0x10ffff&&!(cp>=0xd800&&cp<=0xdfff)?String.fromCodePoint(cp):match;
    });
  }
  // Read a public lesson directory, never upload the browser's study history.
  function resolveLesson(id, item) {
    if (!item) return null;
    const current = account ? item : directory?.[id];
    const url = current && safeUrl(current.url);
    return url ? { title: current.title || 'Lesson', url, type: current.type } : null;
  }
  function ensureDirectory() {
    if (account || directoryPromise || directoryError) return;
    if (directory && Date.now()-directoryFetchedAt < DIRECTORY_TTL) return;
    directory=null;
    // Short-lived public data only; never use it beyond the freshness window.
    try {
      const cached = JSON.parse(sessionStorage.getItem(DIRECTORY_KEY) || 'null');
      const age = cached && Date.now() - cached.fetchedAt;
      if (cached && age >= 0 && age < DIRECTORY_TTL && cached.lessons && typeof cached.lessons === 'object') {
        directory = cached.lessons;
        directoryFetchedAt = cached.fetchedAt;
        return;
      }
    } catch (_) {}
    const endpoint = safeUrl(window.snLessonDirectory?.endpoint);
    if (!endpoint || !window.fetch) {
      directoryError = true;
      return;
    }
    directoryPromise = fetch(endpoint, { credentials: 'omit', cache: 'no-cache', referrerPolicy: 'no-referrer' })
      .then(response => {
        if (!response.ok) throw Error('Lesson directory unavailable');
        return response.json();
      })
      .then(data => {
        if (!data || !data.lessons || typeof data.lessons !== 'object') throw Error('Invalid lesson directory');
        directory = data.lessons;
        directoryFetchedAt = Date.now();
        try { sessionStorage.setItem(DIRECTORY_KEY, JSON.stringify({fetchedAt: directoryFetchedAt, lessons: directory})); } catch (_) {}
      })
      .catch(() => { directoryError = true; })
      .finally(() => { directoryPromise=null; refreshStudy(); refreshProgress(); });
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
    async function update(visit, field) {
      if (!/^\d+$/.test(id) || !url) return false;
      if(account)return accountUpdate(visit?'visit':field,id,!(load().lessons[id]||{})[field]);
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
    render();
    for(const b of lesson.querySelectorAll('[data-sn-action]'))b.disabled=true;
    update(true).then(ok=>{if(!ok)status.textContent='Study history is unavailable.';render();refreshProgress();for(const b of lesson.querySelectorAll('[data-sn-action]'))b.disabled=false;});
    for (const button of lesson.querySelectorAll('[data-sn-action]')) {
      button.addEventListener('click',async()=>{
        for(const b of lesson.querySelectorAll('[data-sn-action]'))b.disabled=true;
        const ok=await update(false,button.dataset.snAction);
        for(const b of lesson.querySelectorAll('[data-sn-action]'))b.disabled=false;
        if(!ok) {
          status.textContent = account ? 'Unable to save changes to your account.' : 'Unable to save changes in this browser.'; return;
        }
        render();refreshProgress();status.textContent=account?'Study account updated.':'Study data updated in this browser.';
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
    const clearHistory = study.querySelector('[data-sn-clear-history]');
    const linkStatus = study.querySelector('[data-sn-study-link-status]');
    if (clear) clear.hidden = false;
    if (clearHistory) clearHistory.hidden = false;
    let clearingHistory = false;
    function renderStudy() {
      const data = Object.entries(load().lessons).filter(([id, item]) => /^\d+$/.test(id) && item && typeof item === 'object')
        .sort((a,b) => (b[1].visited || 0) - (a[1].visited || 0));
      if (clearHistory) clearHistory.disabled = clearingHistory || !data.some(([,item]) => item.visited);
      if (data.length) ensureDirectory();
      if (linkStatus) linkStatus.textContent = account || !data.length || directory ? '' : directoryError ? 'Unable to check lesson links. Your study history remains in this browser.' : 'Checking lesson links…';
      for (const kind of ['saved','completed']) {
        const list = study.querySelector('[data-sn-list="' + kind + '"]');
        const items = data.filter(([,v])=>v[kind]);
        const count = study.querySelector('[data-sn-count="' + kind + '"]');
        if (count) count.textContent = '(' + items.length + ')';
        renderList(kind, list, items);
      }
    }
    // Course lessons are grouped by level and extra material by type; the newest visit comes first.
    const LIST_LIMIT = 5;
    const TYPES = {grammar:'Grammar',vocabulary:'Vocabulary',readings:'Readings',conversations:'Conversations',practice:'Practice',resource:'Resources'};
    const plain = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const courseLevels = [...document.querySelectorAll('.sn-study-level')].map(level => ({
      label: level.querySelector('summary strong').textContent,
      ids: new Set(level.querySelector('[data-sn-progress-ids]').dataset.snProgressIds.split(','))
    }));
    const views = {};
    for (const kind of ['saved','completed']) {
      const tools = study.querySelector('[data-sn-list-tools="' + kind + '"]');
      const view = views[kind] = {tools, filter: 'all', query: '', open: new Map(), all: new Set()};
      if (!tools) continue;
      for (const button of tools.querySelectorAll('[data-sn-filter]')) button.addEventListener('click', () => { view.filter = button.dataset.snFilter; renderStudy(); });
      tools.querySelector('[data-sn-list-search]').addEventListener('input', event => { view.query = plain(event.target.value.trim()); renderStudy(); });
    }
    function renderList(kind, list, items) {
      const view = views[kind];
      const rows = items.map(([id, item]) => {
        const current = resolveLesson(id, item);
        const level = courseLevels.findIndex(entry => entry.ids.has(id));
        return {id, current, title: current?.title || storedTitle(item.title) || 'Lesson', course: level !== -1,
          group: level !== -1 ? courseLevels[level].label : TYPES[current?.type] || 'Other',
          order: level !== -1 ? level : 100 + (Object.keys(TYPES).indexOf(current?.type) + 1 || 50)};
      });
      if (view.tools) {
        view.tools.hidden = !rows.length;
        const totals = {all: rows.length, course: rows.filter(row => row.course).length};
        totals.extra = totals.all - totals.course;
        for (const button of view.tools.querySelectorAll('[data-sn-filter]')) {
          button.setAttribute('aria-pressed', String(button.dataset.snFilter === view.filter));
          button.querySelector('span').textContent = totals[button.dataset.snFilter];
        }
      }
      const shown = rows.filter(row => (view.filter === 'all' || row.course === (view.filter === 'course')) && (!view.query || plain(row.title).includes(view.query)));
      list.replaceChildren();
      if (!shown.length) {
        const empty = document.createElement('p'); empty.className = 'sn-study-empty';
        empty.textContent = rows.length ? 'No lessons match.' : 'No lessons yet.'; list.append(empty);
        return;
      }
      const groups = new Map();
      for (const row of shown) { if (!groups.has(row.group)) groups.set(row.group, []); groups.get(row.group).push(row); }
      // The group with the newest lesson starts open; the learner's own choice wins afterwards.
      const newest = shown[0].group;
      [...groups].sort((a, b) => a[1][0].order - b[1][0].order).forEach(([label, entries]) => {
        const group = document.createElement('details'), summary = document.createElement('summary');
        const name = document.createElement('strong'), total = document.createElement('span'), ul = document.createElement('ul');
        group.className = 'sn-list-group';
        name.textContent = label; total.textContent = entries.length;
        summary.append(name, total);
        group.open = view.query ? true : view.open.has(label) ? view.open.get(label) : label === newest;
        summary.addEventListener('click', () => { if (!view.query) view.open.set(label, !group.open); });
        const nodes = entries.map(row => renderRow(kind, row));
        ul.append(...nodes);
        group.append(summary, ul);
        if (nodes.length > LIST_LIMIT && !view.query && !view.all.has(label)) {
          const hidden = nodes.slice(LIST_LIMIT);
          hidden.forEach(node => { node.hidden = true; });
          const more = document.createElement('button');
          more.type = 'button'; more.className = 'sn-list-more'; more.textContent = 'Show all ' + nodes.length;
          more.addEventListener('click', () => {
            view.all.add(label);
            hidden.forEach(node => { node.hidden = false; });
            more.remove();
            hidden[0].querySelector('a,button')?.focus();
          });
          group.append(more);
        }
        list.append(group);
      });
    }
    function renderRow(kind, {id, current, title}) {
      const row = document.createElement('li');
      const label = document.createElement(current ? 'a' : 'span');
      label.textContent = title;
      if (current) label.href = current.url;
      row.append(label);
      if (!current && (directory || account)) {
        const unavailable = document.createElement('span');
        unavailable.className = 'sn-study-unavailable';
        unavailable.textContent = 'Unavailable';
        row.append(unavailable);
      }
      const remove = document.createElement('button');
      remove.type = 'button'; remove.textContent = 'Remove';
      remove.setAttribute('aria-label', 'Remove ' + title + ' from ' + kind);
      remove.addEventListener('click',async()=>{
        if(account){remove.disabled=true;if(!await accountUpdate(kind,id,false)){remove.disabled=false;status.textContent='Unable to save changes.';return;}renderStudy();return;}
        const store = load();
        if (store.lessons[id]) store.lessons[id][kind] = false;
        if (!persist(prune(store))) { status.textContent = 'Unable to save changes.'; return; }
        renderStudy(); refreshProgress();
      });
      row.append(remove);
      return row;
    }
    refreshStudy = renderStudy;
    renderStudy();
    if (clearHistory) clearHistory.addEventListener('click', async () => {
      if (!window.confirm('Clear your recent visits? Saved and completed lessons will stay.')) return;
      clearingHistory = true;
      clearHistory.disabled = true;
      let ok;
      if (account) {
        ok = await accountUpdate('clear_history');
      } else {
        const data = load();
        for (const [id, item] of Object.entries(data.lessons)) {
          if (!item || (!item.saved && !item.completed)) delete data.lessons[id];
          else delete item.visited;
        }
        ok = persist(data);
      }
      clearingHistory = false;
      renderStudy();
      refreshProgress();
      status.textContent = ok ? 'History cleared. Saved and completed lessons kept.' : 'Unable to clear history.';
    });
    if (clear) clear.addEventListener('click',async()=>{
      if(!window.confirm(account?'Clear study data from your account?':'Clear your saved, completed and recent lessons in this browser?'))return;
      if(account){clear.disabled=true;const ok=await accountUpdate('clear');clear.disabled=false;status.textContent=ok?'Study data cleared.':'Unable to clear study data.';if(ok)renderStudy();return;}
      try { localStorage.removeItem(KEY); renderStudy(); refreshProgress(); status.textContent = 'Study data cleared.'; }
      catch (_) { status.textContent = 'Unable to clear study data.'; }
    });
    window.addEventListener('storage', e => { if (e.key === KEY) renderStudy(); });
    // One list at a time: levels, saved or completed.
    const tabs = [...document.querySelectorAll('.sn-study-tabs [role=tab]')];
    function selectTab(tab) {
      for (const other of tabs) {
        const active = other === tab;
        other.setAttribute('aria-selected', String(active));
        other.tabIndex = active ? 0 : -1;
        document.getElementById(other.getAttribute('aria-controls')).hidden = !active;
      }
    }
    tabs.forEach((tab, i) => {
      tab.tabIndex = tab.getAttribute('aria-selected') === 'true' ? 0 : -1;
      tab.addEventListener('click', () => selectTab(tab));
      tab.addEventListener('keydown', event => {
        const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
        if (!step) return;
        const target = tabs[(i + step + tabs.length) % tabs.length];
        selectTab(target); target.focus(); event.preventDefault();
      });
    });
    // Offer lessons kept in this browser before signing in. Never move them without asking: the browser may be shared.
    const importer = account && document.querySelector('[data-sn-import]');
    if (importer) {
      let guest = {};
      try { guest = JSON.parse(localStorage.getItem(KEY) || 'null')?.lessons || {}; } catch (_) {}
      const items = Object.fromEntries(Object.entries(guest)
        .filter(([id, item]) => /^\d+$/.test(id) && item && (item.saved || item.completed)).slice(0, 500)
        .map(([id, item]) => [id, {saved: Boolean(item.saved), completed: Boolean(item.completed), visited: Number(item.visited) || 0}]));
      const total = Object.keys(items).length;
      const button = importer.querySelector('[data-sn-import-button]');
      importer.querySelector('[data-sn-import-text]').textContent = 'This browser has ' + total + (total === 1 ? ' lesson' : ' lessons') + ' saved or completed without an account.';
      importer.hidden = !total;
      button.addEventListener('click', async () => {
        button.disabled = true;
        const ok = await accountUpdate('import', 0, false, items);
        button.disabled = false;
        if (!ok) { status.textContent = 'Unable to add the lessons to your account.'; return; }
        try { localStorage.removeItem(KEY); } catch (_) {}
        importer.hidden = true;
        renderStudy();
        status.textContent = 'Lessons added to your account.';
      });
    }
  }
  let levelOpened=false;
  function refreshProgress(){
    const records=load().lessons;
    for(const block of document.querySelectorAll('[data-sn-progress-ids]')){
      const ids=block.dataset.snProgressIds.split(','),count=ids.filter(id=>records[id]?.completed).length;
      block.querySelector('[data-sn-progress-count]').textContent=count+' of '+ids.length;
      const bar=block.querySelector('[role=progressbar]');bar.setAttribute('aria-valuenow',String(count));bar.firstElementChild.style.width=(100*count/ids.length)+'%';
    }
    const levels=[...document.querySelectorAll('.sn-study-level')];
    if(levels.length&&!levelOpened){
      // Start with the level of the most recent lesson, or the first one.
      const recent=Object.entries(records).filter(([,v])=>v&&v.visited).sort((a,b)=>b[1].visited-a[1].visited);
      const found=recent.map(([id])=>levels.find(l=>l.querySelector('[data-sn-progress-ids]').dataset.snProgressIds.split(',').includes(id))).find(Boolean);
      (found||levels[0]).open=true;levelOpened=true;
    }
    for(const row of document.querySelectorAll('[data-sn-lesson-id]')){
      const state=records[row.dataset.snLessonId]||{},label=row.querySelector('[data-sn-completion]');
      if(label){label.hidden=!state.completed;label.textContent=state.completed?'Completed ✓':'';}
      row.classList.toggle('sn-completed',Boolean(state.completed));
    }
    for(const module of document.querySelectorAll('.starter-module')){
      const block=module.querySelector('[data-sn-module-progress]');if(!block)continue;
      const ids=[...new Set([...module.querySelectorAll('[data-sn-lesson-id]')].map(n=>n.dataset.snLessonId))];if(!ids.length){block.hidden=true;continue;}
      const count=ids.filter(id=>records[id]?.completed).length;block.hidden=false;
      const bar=block.querySelector('[role=progressbar]');bar.setAttribute('aria-valuemax',String(ids.length));bar.setAttribute('aria-valuenow',String(count));bar.firstElementChild.style.width=(100*count/ids.length)+'%';block.querySelector('[data-sn-module-count]').textContent=count+' of '+ids.length+' available lessons completed';
    }
    const resume=document.querySelector('[data-sn-resume]');
    if (resume) {
      const candidates = Object.entries(records).filter(([id, v]) => /^\d+$/.test(id) && v && !v.completed && v.visited)
        .sort((a,b) => b[1].visited-a[1].visited);
      if (candidates.length) ensureDirectory();
      const recent = candidates.map(([id, item]) => { const found = resolveLesson(id,item); return found && {...found, id}; }).find(Boolean);
      resume.hidden = !recent;
      if (recent) {
        const a = resume.querySelector('[data-sn-resume-link]');
        a.href = recent.url;
        const place = resume.querySelector('[data-sn-resume-place]');
        const module = place && [...document.querySelectorAll('.sn-study-level li')].find(row => row.querySelector('[data-sn-progress-ids]').dataset.snProgressIds.split(',').includes(recent.id));
        if (place) place.textContent = module ? module.closest('.sn-study-level').querySelector('summary strong').textContent + ' · Module ' + module.querySelector('a').textContent : '';
        a.textContent = recent.title + ' →';
      }
    }
  }
  refreshProgress();
  document.addEventListener('sn:catalog-updated',refreshProgress);window.addEventListener('storage',e=>{if(e.key===KEY&&!account)refreshProgress();});
  document.addEventListener('visibilitychange',()=>{if(!document.hidden){refreshStudy();refreshProgress();}});
  const content=document.querySelector('.sn-single-page .sn-post-content');
  if (content && lesson) {
    // One set of controls and one contents index. On narrow screens move the
    // same elements before the article; keep lesson resources after the text.
    const tools=document.createElement('div');
    tools.className='sn-lesson-tools';
    tools.append(lesson);
    const headings=[...content.querySelectorAll('h2')].filter(h=>h.textContent.trim()&&!h.closest('.sn-lesson-cta,.sn-lesson-audio'));
    const wide=window.matchMedia('(min-width: 851px)');
    let toc=null;
    if(headings.length>=2){
      toc=document.createElement('nav');toc.className='sn-lesson-toc';toc.setAttribute('aria-label','Lesson contents');
      const details=document.createElement('details'),summary=document.createElement('summary'),list=document.createElement('ul');
      const label=document.createElement('span'),count=document.createElement('small');
      label.textContent='In this lesson';count.className='sn-lesson-toc-count';count.textContent=headings.length+' sections';
      summary.append(label,count);details.open=false;details.append(summary,list);toc.append(details);
      headings.forEach((h,i)=>{
        let id=h.id;
        if(!id||document.getElementById(id)!==h){
          id='sn-section-'+(i+1);
          while(document.getElementById(id))id+='-x';
          h.id=id;
        }
        const li=document.createElement('li'),a=document.createElement('a');
        a.href='#'+encodeURIComponent(id);a.textContent=h.textContent.trim();li.append(a);list.append(li);
      });
    }
    let layout=content.closest('.sn-lesson-layout');
    if(!layout){
      layout=document.createElement('div');layout.className='sn-lesson-layout';
      content.before(layout);layout.append(content);
    }
    let sidebar=layout.querySelector(':scope > .sn-sidebar');
    if(!sidebar){
      sidebar=document.createElement('aside');sidebar.className='sn-sidebar sn-lesson-tools-sidebar';
      sidebar.setAttribute('aria-label','Lesson tools');layout.append(sidebar);
    }
    content.closest('.sn-single-page').classList.add('sn-has-lesson-tools');
    content.closest('.sn-lesson--single-column')?.classList.remove('sn-lesson--single-column');
    const video=sidebar.querySelector(':scope > .sn-video-lesson');
    function placeTools(){
      const active=document.activeElement;
      const focused=active&&(tools.contains(active)||toc?.contains(active))?active:null;
      if(wide.matches){
        sidebar.prepend(tools);sidebar.hidden=false;
        if(toc)(video||tools).after(toc);
      }else{
        content.before(tools);
        if(toc)content.before(toc);
        if(sidebar.classList.contains('sn-lesson-tools-sidebar'))sidebar.hidden=true;
      }
      if(focused&&document.activeElement!==focused)focused.focus({preventScroll:true});
    }
    placeTools();
    if(wide.addEventListener)wide.addEventListener('change',placeTools);
    else wide.addListener(placeTools);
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
