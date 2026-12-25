(function(){
const root=document.querySelector('[data-sn-catalog]');if(!root||!window.fetch||!window.DOMParser)return;
let form=root.querySelector('[data-sn-catalog-form]'),results=root.querySelector('[data-sn-catalog-results]'),timer,request=0,controller=null;
const heading=root.querySelector('[data-sn-catalog-heading]');
function attach(){form.classList.add('js-ready');}
function urlFor(){const url=new URL(form.action,location.href);for(const [k,v] of new FormData(form))if(v||k==='s')url.searchParams.set(k,v);return url;}
function cancel(){const id=++request;if(controller)controller.abort();return id;}
async function load(url,push,move){const id=cancel();controller=window.AbortController?new AbortController():null;results.setAttribute('aria-busy','true');
try{
const endpoint=new URL(url,location.href);endpoint.searchParams.set('sn_fragment','catalog');
const response=await fetch(endpoint,{credentials:'same-origin',...(controller?{signal:controller.signal}:{})});
if(id!==request)return;if(!response.ok)throw Error();
const doc=new DOMParser().parseFromString(await response.text(),'text/html'),next=doc.querySelector('[data-sn-catalog-results]'),newForm=doc.querySelector('[data-sn-catalog-form]'),newHeading=doc.querySelector('[data-sn-catalog-heading]');
if(!next||!newForm)throw Error();if(id!==request)return;
const focused=document.activeElement?.id;if(focused!=='sn-catalog-q'){form.replaceWith(newForm);form=newForm;attach();if(focused)document.getElementById(focused)?.focus();}else{for(const select of form.querySelectorAll('select')){const replacement=newForm.querySelector('#'+select.id);if(replacement)select.replaceWith(replacement);}}
if(heading&&newHeading)heading.textContent=newHeading.textContent;
results.innerHTML=next.innerHTML;results.setAttribute('aria-busy','false');if(push)history.pushState(null,'',url);else history.replaceState(null,'',url);document.dispatchEvent(new Event('sn:catalog-updated'));if(move){results.setAttribute('tabindex','-1');results.focus();results.scrollIntoView({block:'start'});}
}catch(error){if(id!==request||error.name==='AbortError')return;location.assign(url);}
finally{if(id===request)controller=null;}}
root.addEventListener('input',e=>{if(e.target.id!=='sn-catalog-q')return;clearTimeout(timer);const current=cancel();timer=setTimeout(()=>{if(current===request)load(urlFor(),false,false);},300);});
root.addEventListener('change',e=>{if(e.target.tagName!=='SELECT')return;clearTimeout(timer);if(e.target.id==='sn-catalog-type')form.querySelector('#sn-catalog-topic').value='';load(urlFor(),true,false);});
root.addEventListener('submit',e=>{if(e.target!==form)return;e.preventDefault();clearTimeout(timer);load(urlFor(),true,false);});
root.addEventListener('click',e=>{const a=e.target.closest('.grammar-catalog-pagination a');if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();clearTimeout(timer);load(a.href,true,true);});
window.addEventListener('popstate',()=>location.reload());attach();
})();
