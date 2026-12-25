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
     let zone=Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Argentina/Buenos_Aires';
     let localFormat=new Intl.DateTimeFormat('en-GB',{timeZone:zone,hour:'2-digit',minute:'2-digit',hourCycle:'h23'});
     let localDay=new Intl.DateTimeFormat('en-US',{timeZone:zone,weekday:'long'});
     const baDate=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Argentina/Buenos_Aires',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
     const part=k=>Number(baDate.find(p=>p.type===k).value);
     const today=new Date(Date.UTC(part('year'),part('month')-1,part('day')));
     const monday=new Date(today);monday.setUTCDate(today.getUTCDate()-((today.getUTCDay()+6)%7));
     const instant=(i,t)=>{const [h,m]=t.split(':').map(Number);return new Date(monday.getTime()+i*86400000+(h+3)*3600000+m*60000);};
     const names=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
     const ranges=[['09:00','10:00'],['11:00','13:00'],['17:00','19:00'],['20:30','22:00']];
     const promoRanges=[['09:00','12:00'],['17:00','20:00']];
     const rows=[...form.querySelectorAll('[data-weekday]')];
     const timezone=document.getElementById('sn-book-timezone');
     const selector=document.createElement('select');
     selector.id='sn-book-display-zone';
     const label=document.createElement('label');label.htmlFor=selector.id;label.textContent='Your time zone';
     const common=[['Los Angeles','America/Los_Angeles'],['Denver','America/Denver'],['Chicago','America/Chicago'],['New York','America/New_York'],['Mexico City','America/Mexico_City'],['Buenos Aires','America/Argentina/Buenos_Aires'],['London','Europe/London'],['Paris / Berlin / Madrid','Europe/Paris'],['Athens / Helsinki','Europe/Athens'],['Dubai','Asia/Dubai'],['New Delhi','Asia/Kolkata'],['Singapore','Asia/Singapore'],['Tokyo','Asia/Tokyo'],['Sydney','Australia/Sydney']];
     selector.add(new Option('My local time ('+zone.replace(/_/g,' ')+')',zone));
     common.filter(x=>x[1]!==zone).forEach(([name,z])=>selector.add(new Option(name,z)));
     selector.value=zone;
     const zoneField=document.getElementById('sn-book-zone');if(zoneField)zoneField.value=zone;
     if(timezone){timezone.before(label,selector);}
     const renderAvailability=()=>{
     if(rows.length===7&&timezone){
       const grouped=names.map(()=>[]);
       for(let i=0;i<6;i++){
         for(const [start,end] of (i<4?ranges:promoRanges)){
           const a=instant(i,start),b=instant(i,end),d=names.indexOf(localDay.format(a));
           grouped[d].push({label:localFormat.format(a)+'–'+localFormat.format(b)+(localDay.format(a)!==localDay.format(b)?' (+1 day)':''),promo:i>=4});
         }
       }
       let previous=null;
       rows.forEach((row,i)=>{
         row.style.display=i===6&&!grouped[i].length?'none':'';
         const target=row.querySelector('div');target.replaceChildren();
         if(!grouped[i].length){const s=document.createElement('span');s.textContent='Unavailable';target.append(s);}
         const regular=grouped[i].filter(x=>!x.promo).map(x=>x.label);
         const promo=grouped[i].filter(x=>x.promo).map(x=>x.label);
         target.replaceChildren();
         for(const values of [regular,promo]){if(values.length){const s=document.createElement('span');s.textContent=values.join(' · ');target.append(s);if(values===promo){const small=document.createElement('small');small.textContent='4 × 2 only';target.append(small);}}}
         if(!grouped[i].length)target.textContent='Unavailable';
         row.querySelector('strong').textContent=names[i];
         const signature=JSON.stringify(grouped[i]);
         if(previous&&previous.signature===signature&&grouped[i].length){row.style.display='none';previous.row.querySelector('strong').textContent=names[previous.start]+'–'+names[i];}
         else previous={signature,row,start:i};
       });
       timezone.textContent='Times in your selected zone · This week';
     }
     };
     renderAvailability();
     const update=()=>{
       const promo=plan.value==='promotion';
       const days=promo?['Friday','Saturday']:['Monday','Tuesday','Wednesday','Thursday'];
       const hours=promo?['09:00','10:00','11:00','17:00','18:00','19:00']:['09:00','11:00','12:00','17:00','18:00','20:30','21:00'];
       for(const [field,values,label] of [[day,days,'Select a day'],[hour,hours,'Select a time']]){
         const old=field.value;field.replaceChildren(new Option(label,''),...values.map(v=>new Option(v,v)));field.value=values.includes(old)?old:'';
       }
     };
     const relabelHours=()=>{
       const i=names.indexOf(day.value);
       const label=form.querySelector('label[for="sn-book-hour"]');
       if(label)label.textContent=i<0?'Preferred time (select a day first)':'Preferred time (your local time)';
       for(const opt of hour.options){if(opt.value){const date=i<0?null:instant(i,opt.value);opt.textContent=date?localDay.format(date)+' '+localFormat.format(date)+' ('+opt.value+' Buenos Aires)':opt.value+' Buenos Aires';}}
     };
     plan.addEventListener('change',()=>{update();relabelHours();});
     day.addEventListener('change',relabelHours);update();relabelHours();
     selector.addEventListener('change',()=>{
       zone=selector.value;if(zoneField)zoneField.value=zone;
       localFormat=new Intl.DateTimeFormat('en-GB',{timeZone:zone,hour:'2-digit',minute:'2-digit',hourCycle:'h23'});
       localDay=new Intl.DateTimeFormat('en-US',{timeZone:zone,weekday:'long'});
       renderAvailability();relabelHours();
     });
     content.querySelectorAll('[data-book-plan]').forEach(link=>link.addEventListener('click',event=>{
       event.preventDefault();plan.value=link.dataset.bookPlan;update();relabelHours();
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

