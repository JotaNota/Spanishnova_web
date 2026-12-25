/* Progressive enhancement of WordPress page content: retain every node and link. */
(function(){
 'use strict';
 const main=document.getElementById('sn-info-page');
 const content=document.getElementById('sn-info-content');
 if(!main||!content)return;
 // Classes contains its own responsive layout and native billing controls.
 if(main.classList.contains('sn-info-page--classes')&&content.querySelector('#sn-classes-layout')){
   content.classList.add('sn-info-classes-custom');
   const form=document.getElementById('sn-booking');
   if(form){
     const plan=document.getElementById('sn-book-plan'),day=document.getElementById('sn-book-day'),hour=document.getElementById('sn-book-hour');
     const update=()=>{
       const promo=plan.value==='promotion';
       const days=promo?['Friday','Saturday']:['Monday','Tuesday','Wednesday','Thursday'];
       const hours=promo?['09:00','10:00','11:00','17:00','18:00','19:00']:['09:00','11:00','12:00','17:00','18:00','20:30','21:00'];
       for(const [field,values,label] of [[day,days,'Select a day'],[hour,hours,'Select a time']]){
         const old=field.value;field.replaceChildren(new Option(label,''),...values.map(v=>new Option(v,v)));field.value=values.includes(old)?old:'';
       }
     };
     plan.addEventListener('change',update);update();
     content.querySelectorAll('[data-book-plan]').forEach(link=>link.addEventListener('click',event=>{
       event.preventDefault();plan.value=link.dataset.bookPlan;update();
       form.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
       plan.focus({preventScroll:true});
     }));
   }
   return;
 }
 if(content.querySelector('.sn-inquiry-section, #sn-donate-layout'))return;
 const children=[...content.children];
 if(!children.length)return;
 // Existing section wrappers already express content boundaries.
 const hasSections=children.some(el=>el.tagName==='SECTION'||el.classList.contains('wp-block-group'));
 const make=(className)=>{const e=document.createElement('section');e.className=className;return e;};
 const grid=document.createElement('div');
 grid.className='sn-info-grid';
 if(hasSections){
   let pending=null;
   children.forEach(el=>{
     if(el.tagName==='SECTION'||el.classList.contains('wp-block-group')){
       if(pending && pending.children.length)grid.append(pending);
       pending=null;
       el.classList.add('sn-info-card');
       grid.append(el);
     }else{
       if(!pending)pending=make('sn-info-card sn-info-card--lead');
       pending.append(el);
     }
   });
   if(pending && pending.children.length)grid.append(pending);
 }else{
   // Split only at top-level headings. Nested Gutenberg structures stay intact.
   const headingLevel=children.some(el=>el.tagName==='H2')?'H2':
     children.some(el=>el.tagName==='H3')?'H3':null;
   if(!headingLevel)return;
   let section=null;
   children.forEach(el=>{
     if(el.tagName===headingLevel){
       if(section&&section.children.length)grid.append(section);
       section=make('sn-info-card');
     }
     if(!section)section=make('sn-info-card sn-info-card--lead');
     section.append(el);
   });
   if(section&&section.children.length)grid.append(section);
 }
 if(!grid.children.length)return;
 content.append(grid);
 content.classList.add('sn-info-enhanced');
})();

