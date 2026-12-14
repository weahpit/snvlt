'use strict';
(() => {
 let active=null, sequence=0, mutation=false, pinned=true, pendingPop=null;
 const instances=new Set();
 const loader=()=>document.getElementById('loading-modal');
 function loading(on){const el=loader();if(el){el.hidden=!on;}if(on){document.body.setAttribute('aria-busy','true');}else{document.body.removeAttribute('aria-busy');}}
 function error(message){document.querySelector('.client-error')?.remove();const box=document.createElement('div');box.className='client-error';box.setAttribute('role','alert');box.textContent=message;const close=document.createElement('button');close.type='button';close.textContent='Fermer';close.addEventListener('click',()=>box.remove());box.append(close);document.body.append(box);}
 function safeUrl(value){try{const url=new URL(value,window.location.href);return url.origin===window.location.origin && ['http:','https:'].includes(url.protocol)?url:null;}catch{return null;}}
 function nativeLink(a,url){return a.hasAttribute('download') || a.hasAttribute('data-native') || (a.target && a.target!=='_self') || /(?:table_export=csv)|(?:\/(?:apk|telecharger|download)(?:\/|$))|(?:\.(?:pdf|csv|zip|apk|jpg|png|webp)(?:$|\?))/i.test(url.pathname+url.search);}
 function cleanFragment(html){const template=document.createElement('template');template.innerHTML=html;template.content.querySelectorAll('script,iframe,object,embed,base,meta,link,style').forEach(n=>n.remove());template.content.querySelectorAll('*').forEach(el=>{for(const attr of [...el.attributes]){const name=attr.name.toLowerCase();const value=attr.value.trim();if(name.startsWith('on') || name==='srcdoc' || (['href','src','action','formaction','xlink:href'].includes(name) && /^(?:javascript|data|vbscript):/i.test(value))){el.removeAttribute(attr.name);}}});return template.content;}
 function initialize(){
  // Reattach live password feedback after each Ajax render. No password is transmitted here.
  document.querySelectorAll('input[data-password-strength]').forEach(input=>{
   if(input.dataset.strengthBound){return;}input.dataset.strengthBound='1';const parent=input.closest('label')||input.parentElement,form=input.closest('form')||parent;
   const meter=parent.querySelector('meter')||form.querySelector('meter'),message=parent.querySelector('.password-strength-message')||form.querySelector('.password-strength-message');
   const update=()=>{const password=input.value;let score=0;if(Array.from(password).length>=8){score=1;if(Array.from(password).length>=12){score++;}if(/[A-Z]/.test(password)&&/[a-z]/.test(password)){score++;}if(/\d/.test(password)&&/[^a-zA-Z0-9]/.test(password)){score++;}}if(meter){meter.value=score;meter.setAttribute('aria-valuenow',String(score));meter.title='Force du mot de passe mise à jour pendant la saisie';}if(message){message.textContent=['Trop court (8 caractères minimum)','Faible','Moyen','Bon','Fort'][score];}};
   input.addEventListener('input',update);update();
  });
  document.querySelectorAll('[data-registration-operator]').forEach(operator=>{
   const form=operator.closest('form'),organization=form?.querySelector('[data-registration-organization]');if(!organization){return;}
   const options=[...organization.options].filter(option=>option.value).map(option=>option.cloneNode(true));const initial=organization.value;
   const update=(selected='')=>{const placeholder=document.createElement('option');placeholder.value='';placeholder.textContent=operator.value?'Choisir une organisation':'Choisissez d’abord un type opérateur';organization.replaceChildren(placeholder);const matching=options.filter(option=>option.dataset.operator===operator.value);matching.forEach(option=>organization.append(option.cloneNode(true)));organization.disabled=!operator.value;if(selected && matching.some(option=>option.value===selected)){organization.value=selected;}const hint=form.querySelector('[data-organization-hint]');if(hint){hint.textContent=!operator.value?'Choisissez votre type opérateur pour filtrer les organisations.':matching.length?matching.length+' organisation(s) avec responsable actif.':'Aucune organisation disponible pour ce type opérateur.';}};
   operator.addEventListener('change',()=>update());update(initial);
  });

  document.getElementById('loading-dismiss')?.addEventListener('click',()=>loading(false));
  const pin=document.getElementById('pin-menu'),shell=document.querySelector('.navigation-shell');if(pin){pin.checked=pinned;const update=()=>{pinned=pin.checked;shell?.classList.toggle('is-pinned',pinned);document.querySelector('.app-header')?.classList.toggle('is-pinned',pinned);};pin.addEventListener('change',update);update();}
  if(window.Choices){document.querySelectorAll('select[multiple]').forEach(select=>{if(select.disabled){return;}instances.add(new window.Choices(select,{allowHTML:false,removeItemButton:true,searchEnabled:true,shouldSort:false,itemSelectText:'Sélectionner',noResultsText:'Aucun résultat',noChoicesText:'Aucun choix disponible',searchPlaceholderValue:'Rechercher…'}));});}
  document.querySelectorAll('[data-column-filter]').forEach(input=>{input.disabled=false;input.removeAttribute('name');const filter=()=>{const form=document.getElementById(input.getAttribute('form'));if(!form){return;}const prefix='t'+form.id.split('-').pop()+'_';form.elements.namedItem(prefix+'column').value=input.getAttribute('data-column-filter');form.elements.namedItem(prefix+'filter').value=input.value;form.requestSubmit();};input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();filter();}});const button=document.createElement('button');button.type='button';button.textContent='Filtrer';button.addEventListener('click',filter);input.after(button);});
  document.querySelectorAll('table').forEach(table=>{const heads=[...table.querySelectorAll('thead tr:first-child > th')];const index=heads.findIndex(h=>/^actions?$/i.test(h.textContent.trim()));if(index<0){return;}heads[index].classList.add('actions-heading');table.querySelectorAll('tbody > tr').forEach(row=>{const cell=row.cells[index];if(!cell || cell.colSpan>1){return;}cell.classList.add('actions-cell');if(cell.querySelector(':scope > .actions-group')){return;}const group=document.createElement('div');group.className='actions-group';while(cell.firstChild){group.append(cell.firstChild);}cell.append(group);});});
 }
 function apply(payload,url,mode){
  const fragment=cleanFragment(payload.html);instances.forEach(instance=>{try{instance.destroy();}catch{}});instances.clear();document.body.replaceChildren(fragment);document.body.className=payload.bodyClass||'';document.title=payload.title||'SNVLT';document.documentElement.lang=payload.lang||'fr';document.documentElement.setAttribute('data-theme',payload.theme||'foret');
  // Revalidate the dynamic stylesheet after global appearance updates.
  document.querySelectorAll('head link[rel="stylesheet"]').forEach(link=>{const u=safeUrl(link.href);if(u && /\/portail\/apparence\.css$/.test(u.pathname)){u.searchParams.set('_client',String(Date.now()));link.href=u.href;}});
  if(mode==='push'){window.history.pushState({snvlt:true},'',url);}else if(mode==='replace'){window.history.replaceState({snvlt:true},'',url);}
  initialize();loading(false);const main=document.getElementById('main');if(main){main.setAttribute('tabindex','-1');main.focus({preventScroll:true});}if(mode!=='pop'){window.scrollTo(0,0);}
 }
 async function navigate(url,{method='GET',body=null,mode='push'}={}){
  if(mutation){return;}if(active){active.abort();}active=new AbortController();const controller=active;const id=++sequence;mutation=method!=='GET';loading(true);
  try{
   const response=await fetch(url.href,{method,body,credentials:'same-origin',headers:{'Accept':'application/json, text/html;q=0.9','X-Requested-With':'XMLHttpRequest','X-SNVLT-Client':'twig-api-v1'},signal:controller.signal,redirect:'follow'});
   if(id!==sequence){return;}const finalUrl=safeUrl(response.url);if(!finalUrl){throw new Error('Redirection externe non prise en charge.');}
   const disposition=response.headers.get('Content-Disposition')||'';
   if(/attachment/i.test(disposition)){
    const blob=await response.blob();const downloadUrl=URL.createObjectURL(blob);const a=document.createElement('a');a.href=downloadUrl;a.download=(disposition.match(/filename="?([^";]+)/i)?.[1]||'export').replace(/[\\/]/g,'_');a.click();setTimeout(()=>URL.revokeObjectURL(downloadUrl),1000);return;
   }
   if(response.status===204){return;}
   const type=response.headers.get('Content-Type')||'';let payload;
   if(type.includes('application/json')){payload=await response.json();if(payload.protocol!=='snvlt.twig-api.v1' || typeof payload.html!=='string'){throw new Error('Réponse API incompatible.');}}
   else if(type.includes('text/html')){const html=await response.text();const doc=new DOMParser().parseFromString(html,'text/html');if(!doc.getElementById('main')){throw new Error('Réponse serveur non affichable.');}payload={html:doc.body.innerHTML,title:doc.title,bodyClass:doc.body.className,theme:doc.documentElement.getAttribute('data-theme'),lang:doc.documentElement.lang};}
   else{throw new Error('Ce contenu doit être ouvert ou téléchargé séparément.');}
   if(id!==sequence){return;}apply(payload,finalUrl.href,mode);if(!response.ok){error('Le serveur a refusé la demande ('+response.status+'). Consultez le message affiché.');}
  }catch(e){if(e.name!=='AbortError' && id===sequence){error(method==='GET'?'Chargement impossible. Réessayez.':'Résultat de l’enregistrement non confirmé. Vérifiez les données avant de soumettre à nouveau.');}}
  finally{if(id===sequence){active=null;mutation=false;loading(false);if(pendingPop){const next=pendingPop;pendingPop=null;navigate(next,{mode:'pop'});}}}
 }
 document.addEventListener('click',e=>{const a=e.target.closest('a[href]');if(!a || e.defaultPrevented || e.button!==0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey){return;}const url=safeUrl(a.href);if(!url || nativeLink(a,url) || (url.pathname===window.location.pathname && url.search===window.location.search && url.hash)){return;}e.preventDefault();navigate(url);});
 document.addEventListener('submit',e=>{const form=e.target;if(e.defaultPrevented || !(form instanceof HTMLFormElement) || form.hasAttribute('data-native')){return;}const submitter=e.submitter;const target=submitter?.getAttribute('formtarget')||form.target;if(target && target!=='_self'){return;}const url=safeUrl(submitter?.getAttribute('formaction')||form.action);if(!url){return;}const method=(submitter?.getAttribute('formmethod')||form.method||'GET').toUpperCase();if(!['GET','POST'].includes(method)){return;}e.preventDefault();if(mutation){return;}const data=new FormData(form);if(submitter?.name){data.append(submitter.name,submitter.value);}if(method==='GET'){url.search='';for(const [key,value] of data){if(typeof value==='string'){url.searchParams.append(key,value);}}navigate(url);}else{navigate(url,{method,body:data});}});
 window.addEventListener('popstate',()=>{const url=safeUrl(window.location.href);if(url){if(mutation){pendingPop=url;}else{navigate(url,{mode:'pop'});}}});
 window.addEventListener('pageshow',()=>loading(false));
 initialize();window.history.replaceState({snvlt:true},'',window.location.href);
})();
