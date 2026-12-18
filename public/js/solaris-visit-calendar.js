
(() => {
'use strict';
const key=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
const parse=s=>{const [y,m,d]=s.split('-').map(Number);return new Date(y,m-1,d,12);};
const monthFormat=new Intl.DateTimeFormat('fr-FR',{month:'long',year:'numeric'});
const dateFormat=new Intl.DateTimeFormat('fr-FR',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
document.querySelectorAll('[data-svc]').forEach(root=>{
 const input=root.querySelector('input[type=date]'),cal=root.querySelector('.svc-calendar'),days=root.querySelector('[data-svc-days]'),month=root.querySelector('[data-svc-month]'),prev=root.querySelector('[data-svc-prev]'),next=root.querySelector('[data-svc-next]'),label=root.querySelector('[data-svc-label]'),save=root.querySelector('.svc-save');
 const form=root.querySelector('.svc-form'),autoTickets=root.hasAttribute('data-svc-auto-tickets');
 const min=input.min,maxDate=parse(min);maxDate.setFullYear(maxDate.getFullYear()+2);const max=key(maxDate);input.max=max;
 let view=parse(input.value||min);const allowed=s=>s>=min&&s<=max;
 function sync(){label.textContent=input.value?dateFormat.format(parse(input.value)):'Aucune date choisie';save.disabled=!input.value;}
 function render(focus){
  const y=view.getFullYear(),m=view.getMonth(),first=new Date(y,m,1,12),last=new Date(y,m+1,0,12);
  month.textContent=monthFormat.format(first);days.replaceChildren();
  for(const name of ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim']){const el=document.createElement('span');el.className='svc-weekday';el.textContent=name;days.append(el);}
  for(let i=0;i<(first.getDay()+6)%7;i++)days.append(document.createElement('span'));
  for(let d=1;d<=last.getDate();d++){
    const date=new Date(y,m,d,12),id=key(date),b=document.createElement('button');b.type='button';b.className='svc-day';b.textContent=d;b.dataset.date=id;b.disabled=!allowed(id);b.tabIndex=-1;b.setAttribute('aria-label',dateFormat.format(date));b.setAttribute('aria-pressed',String(input.value===id));if(id===min)b.setAttribute('aria-current','date');
    b.addEventListener('click',()=>{
      input.value=id;sync();render(id);days.querySelector('[data-date="'+id+'"]')?.classList.add('is-pop');
      if(autoTickets){
        if(typeof form.requestSubmit==='function')form.requestSubmit(save);
        else save.click();
      }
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
 render();sync();input.type='hidden';root.querySelector('.svc-fallback').hidden=true;cal.hidden=false;
});
})();
