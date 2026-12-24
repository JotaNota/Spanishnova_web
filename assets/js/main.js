document.addEventListener('click', function (event) {
  if (!event.target.matches('.sn-conj-check, .sn-conj-reset')) return;

  const practice = event.target.closest('.sn-conjugation-practice');
  if (!practice) return;

  if (event.target.matches('.sn-conj-reset')) {
    practice.querySelectorAll('input[data-answer]').forEach(function (input) {
      input.value = '';
    });

    practice.querySelectorAll('.sn-conj-feedback').forEach(function (feedback) {
      feedback.innerHTML = '';
    });

    return;
  }

  practice.querySelectorAll('input[data-answer]').forEach(function (input) {
    const row = input.closest('tr');
    const feedback = row.querySelector('.sn-conj-feedback');

    const expectedRaw = input.dataset.answer.trim();
    const expected = expectedRaw.toLowerCase();
    const value = input.value.trim().toLowerCase();

    if (value === expected) {
      feedback.innerHTML = '<span class="sn-feedback-symbol is-correct">&#10003;</span>';
    } else {
      feedback.innerHTML = '<span class="sn-feedback-symbol is-wrong">&#10005;</span> <strong>' + expectedRaw + '</strong>';
    }
  });
});

(function () {
  const contact = document.querySelector('[data-sn-contact]');
  if (!contact) return;

  const toggle = contact.querySelector('.sn-contact-toggle');
  const panel = contact.querySelector('.sn-contact-panel');
  const panelClose = contact.querySelector('.sn-contact-panel-close');
  const form = contact.querySelector('.sn-contact-form');
  const feedback = contact.querySelector('.sn-contact-feedback');
  const submit = contact.querySelector('.sn-contact-submit');
  const nameField = contact.querySelector('#sn-contact-name');
  if(!toggle||!panel||!panelClose||!form||!feedback||!submit)return;
  let opener=toggle;
  function closePanel(restore){const wasOpen=!panel.hidden;panel.hidden=true;toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Open contact form');if(wasOpen&&restore)opener.focus();}
  function openPanel(source){opener=source||toggle;panel.hidden=false;toggle.setAttribute('aria-expanded','true');toggle.setAttribute('aria-label','Close contact form');nameField.focus();}
  toggle.addEventListener('click',()=>panel.hidden?openPanel(toggle):closePanel(true));
  document.querySelectorAll('#sn-classes-layout .snc-price-card').forEach(card=>{const name=card.querySelector('h4')?.textContent,price=card.querySelector('.snc-price-summary')?.textContent;if(!name||!price)return;const link=document.createElement('a');link.href='/contact/';link.className='sn-plan-inquiry';link.dataset.snContactPlan=name+' ('+price.trim()+')';link.textContent='Ask about this plan →';card.append(link);});
  document.querySelectorAll('#sn-classes-layout .snc-promotion a[href*="contact"]').forEach(a=>a.dataset.snContactPlan='4 × 2 promotion');
  document.querySelectorAll('.sn-lesson-contact-button,[data-sn-contact-plan]').forEach(button=>button.addEventListener('click',event=>{event.preventDefault();const plan=button.dataset.snContactPlan;if(plan)form.elements.message.value='I am interested in '+plan+'. What times are available?';openPanel(button);}));
  panelClose.addEventListener('click',()=>closePanel(true));
  document.addEventListener('click',event=>{if(!contact.contains(event.target)&&!event.target.closest('.sn-lesson-contact-button,[data-sn-contact-plan]'))closePanel(false);});
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!panel.hidden)closePanel(true);});
  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!form.reportValidity() || submit.disabled) return;

    submit.disabled = true;
    feedback.textContent = 'Sending…';
    try {
      const response = await fetch(form.dataset.endpoint, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin'
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.data?.message || 'Message could not be sent. Please try again.');
      }
      form.reset();
      feedback.textContent = 'Message sent. Thank you!';
    } catch (error) {
      feedback.textContent = error.message || 'Message could not be sent. Please try again.';
    } finally {
      submit.disabled = false;
    }
  });
})();

/* Mobile navigation: search stays visible; category links remain real links. */
(function(){
  const toggle=document.querySelector('.sn-nav-toggle');
  const nav=document.getElementById('sn-primary-navigation');
  if(!toggle||!nav||!window.matchMedia)return;
  const small=window.matchMedia('(max-width: 980px)');
  const submenus=Array.from(nav.querySelectorAll('.sn-submenu-toggle'));
  function collapseTopics(){
    submenus.forEach(button=>{button.setAttribute('aria-expanded','false');button.closest('.has-submenu')?.classList.remove('is-expanded');});
  }
  function setMenu(open){
    nav.hidden=!open;
    toggle.setAttribute('aria-expanded',String(open));
    if(!open)collapseTopics();
  }
  function applyViewport(){
    toggle.hidden=!small.matches;
    submenus.forEach(button=>{button.hidden=!small.matches;});
    collapseTopics();
    setMenu(!small.matches);
  }
  toggle.addEventListener('click',()=>setMenu(nav.hidden));
  submenus.forEach(button=>button.addEventListener('click',()=>{
    const wasOpen=button.getAttribute('aria-expanded')==='true';
    collapseTopics();
    if(!wasOpen){button.setAttribute('aria-expanded','true');button.closest('.has-submenu')?.classList.add('is-expanded');}
  }));
  document.addEventListener('keydown',event=>{
    if(event.key==='Escape'&&small.matches&&!nav.hidden){setMenu(false);toggle.focus();}
  });
  if(small.addEventListener)small.addEventListener('change',applyViewport);else small.addListener(applyViewport);
  applyViewport();
})();
