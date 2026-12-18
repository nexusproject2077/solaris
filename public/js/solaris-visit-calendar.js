(() => {
'use strict';
const key=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
const parse=s=>{const [y,m,d]=s.split('-').map(Number);return new Date(y,m-1,d,12);};
const monthFormat=new Intl.DateTimeFormat('fr-FR',{month:'long',year:'numeric'});
const dateFormat=new Intl.DateTimeFormat('fr-FR',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
const currency=new Intl.NumberFormat('fr-FR',{style:'currency',currency:'EUR'});
document.querySelectorAll('[data-svc]').forEach(root=>{
 const input=root.querySelector('input[type=date]'),cal=root.querySelector('.svc-calendar'),days=root.querySelector('[data-svc-days]'),month=root.querySelector('[data-svc-month]'),prev=root.querySelector('[data-svc-prev]'),next=root.querySelector('[data-svc-next]'),label=root.querySelector('[data-svc-label]'),save=root.querySelector('.svc-save[type=submit]');
 const ticketForm=root.closest('[data-ticket-form]'),section=ticketForm?.querySelector('[data-ticket-section]'),ticketLink=root.querySelector('[data-svc-ticket-link]'),dateLabel=ticketForm?.querySelector('[data-ticket-date]'),countLabel=ticketForm?.querySelector('[data-ticket-count]'),totalLabel=ticketForm?.querySelector('[data-ticket-total]'),submit=ticketForm?.querySelector('[data-ticket-submit]'),error=ticketForm?.querySelector('[data-ticket-error]');
 const quantities=ticketForm?Array.from(ticketForm.querySelectorAll('[data-ticket-quantity]')):[];
 const min=input.min,maxDate=parse(min);maxDate.setFullYear(maxDate.getFullYear()+2);const max=key(maxDate);input.max=max;
 const allowed=s=>/^\d{4}-\d{2}-\d{2}$/.test(s)&&s>=min&&s<=max&&key(parse(s))===s;
 if(!allowed(input.value))input.value='';
 let view=parse(input.value||min);
 function updateTickets(){
  if(!ticketForm)return false;
  const validDate=allowed(input.value);
  section.hidden=!validDate;section.removeAttribute('data-awaiting-date');
  ticketLink.hidden=!validDate;
  dateLabel.textContent=validDate?dateFormat.format(parse(input.value)):'À choisir';
  let count=0,total=0,allValid=true;
  quantities.forEach(q=>{
   q.disabled=!validDate;
   const n=Number(q.value),limit=Number(q.max),valid=q.value.trim()!==''&&Number.isInteger(n)&&n>=0&&n<=limit;
   // Une quantité invalide n'entre jamais dans le total et reste identifiable au clavier.
   q.setAttribute('aria-invalid', String(validDate && !valid));
   const help=document.getElementById(q.getAttribute('aria-describedby'));
   if(help){
    help.textContent=validDate&&!valid?'Quantité incorrecte : choisissez un nombre entier de 0 à '+limit+'.':'Choisissez un nombre entier de 0 à '+limit+'.';
    help.classList.toggle('solaris-ticket-quantity__help--error',validDate&&!valid);
   }
   if(!valid)allValid=false;
   else {count+=n;total+=n*Number(q.dataset.priceCents);}
   const card=q.closest('[data-ticket-card]');
   card.classList.toggle('is-selected',valid&&n>0);
   card.querySelectorAll('[data-ticket-step]').forEach(b=>{b.disabled=!validDate||(valid&&(Number(b.dataset.ticketStep)<0?n===0:n===limit));});
  });
  countLabel.textContent=count===0?'Sélectionnez vos quantités':count+' billet'+(count===1?'':'s')+' / pass';
  totalLabel.textContent=currency.format(total/100);
  const ready=validDate&&allValid&&count>0;
  submit.disabled=!ready;
  if(ready)error.hidden=true;
  return ready;
 }
 function sync(){
  const valid=allowed(input.value);
  label.textContent=valid?dateFormat.format(parse(input.value)):'Aucune date choisie';
  if(save)save.disabled=!valid;
  updateTickets();
 }
 function render(focus){
  const y=view.getFullYear(),m=view.getMonth(),first=new Date(y,m,1,12),last=new Date(y,m+1,0,12);
  month.textContent=monthFormat.format(first);days.replaceChildren();
  for(const name of ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim']){const el=document.createElement('span');el.className='svc-weekday';el.textContent=name;days.append(el);}
  for(let i=0;i<(first.getDay()+6)%7;i++)days.append(document.createElement('span'));
  for(let d=1;d<=last.getDate();d++){
    const date=new Date(y,m,d,12),id=key(date),b=document.createElement('button');b.type='button';b.className='svc-day';b.textContent=d;b.dataset.date=id;b.disabled=!allowed(id);b.tabIndex=-1;b.setAttribute('aria-label',dateFormat.format(date));b.setAttribute('aria-pressed',String(input.value===id));if(id===min)b.setAttribute('aria-current','date');
    b.addEventListener('click',event=>{
      const firstSelection=section?.hidden;
      input.value=id;sync();render(id);days.querySelector('[data-date="'+id+'"]')?.classList.add('is-pop');
      if(firstSelection&&event.detail>0)section.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
    });days.append(b);
  }
  prev.disabled=key(new Date(y,m,0,12))<min;next.disabled=key(new Date(y,m+1,1,12))>max;
  const target=(focus||input.value) ? days.querySelector('[data-date="'+(focus||input.value)+'"]:not(:disabled)') : null;
  const tabStop=target||days.querySelector('[data-date]:not(:disabled)');
  if(tabStop)tabStop.tabIndex=0;
  if(focus)tabStop?.focus({preventScroll:true});
 }
 function move(n){view=new Date(view.getFullYear(),view.getMonth()+n,1,12);render();}
 prev.addEventListener('click',()=>move(-1));next.addEventListener('click',()=>move(1));
 days.addEventListener('keydown',e=>{const b=e.target.closest('[data-date]'),offset={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[e.key];if(!b||!offset)return;e.preventDefault();const d=parse(b.dataset.date);d.setDate(d.getDate()+offset);const id=key(d);if(!allowed(id))return;view=d;render(id);});
 if(ticketForm){
  quantities.forEach(q=>{
   q.addEventListener('input',updateTickets);
   q.addEventListener('change',updateTickets);
   q.closest('[data-ticket-card]').querySelectorAll('[data-ticket-step]').forEach(b=>{
    b.addEventListener('click',()=>{
     const current=Number(q.value);
     q.value=String(Math.max(0,Math.min(Number(q.max),(Number.isInteger(current)?current:0)+Number(b.dataset.ticketStep))));
     updateTickets();
    });
   });
  });
  ticketForm.addEventListener('submit',e=>{
   if(updateTickets())return;
   e.preventDefault();
   error.textContent=allowed(input.value)?'Sélectionnez au moins un billet ou un pass et vérifiez les quantités.':'Choisissez une date de visite.';
   error.hidden=false;
  });
 }
 render();sync();input.type='hidden';root.querySelector('.svc-fallback').hidden=true;cal.hidden=false;
});
})();
