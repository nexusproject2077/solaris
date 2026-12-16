
(() => {
    'use strict';
    const main = document.querySelector('main#contenu');
    if (!main) return;
    const icon = (name) => {
        const paths = {eye:'<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',eyeoff:'<path d="m3 3 18 18M10 6.2A12 12 0 0 1 12 6c6.5 0 10 6 10 6a17 17 0 0 1-3.4 3.8M6 7.7A17 17 0 0 0 2 12s3.5 6 10 6a12 12 0 0 0 3-.4"/>',calendar:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h2m4 0h2m-8 3h2"/>',left:'<path d="m15 6-6 6 6 6"/>',right:'<path d="m9 6 6 6-6 6"/>'};
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+paths[name]+'</svg>';
    };
    function button(label, content, cls='sc-button') {
        const b=document.createElement('button');b.type='button';b.className=cls;b.setAttribute('aria-label',label);
        if(content) b.innerHTML=content; else b.textContent=label;
        return b;
    }
    const emit = field => {field.dispatchEvent(new Event('input',{bubbles:true}));field.dispatchEvent(new Event('change',{bubbles:true}));};
    main.querySelectorAll('input[type=number]:not(#kp-height):not([data-ap-height])').forEach(field => {
        if(field.disabled || field.readOnly || field.closest('.sc-stepper')) return;
        const label=field.labels?.[0]?.textContent.trim() || 'la quantité';
        const wrap=document.createElement('div');wrap.className='sc-stepper';field.before(wrap);
        const minus=button('Diminuer : '+label,'−'),plus=button('Augmenter : '+label,'+');
        field.classList.add('sc-number');wrap.append(minus,field,plus);
        function update(){
            const n=field.valueAsNumber,lo=field.min===''?-Infinity:Number(field.min),hi=field.max===''?Infinity:Number(field.max);
            minus.disabled=field.disabled || (Number.isFinite(n)&&n<=lo)||hi<lo;
            plus.disabled=field.disabled || (Number.isFinite(n)&&n>=hi)||hi<lo;
        }
        function change(direction){try{direction>0?field.stepUp():field.stepDown();emit(field);}catch{}update();}
        minus.addEventListener('click',()=>change(-1));plus.addEventListener('click',()=>change(1));field.addEventListener('input',update);field.form?.addEventListener('reset',()=>setTimeout(update));update();
    });
    main.querySelectorAll('input[type=password]').forEach(field=>{
        const wrap=document.createElement('div');wrap.className='sc-password';field.before(wrap);
        const toggle=button('Afficher le mot de passe',icon('eye')+'<span>Afficher</span>');
        toggle.setAttribute('aria-pressed','false');wrap.append(field,toggle);
        toggle.addEventListener('click',()=>{
            const show=field.type==='password';field.type=show?'text':'password';
            toggle.setAttribute('aria-pressed',String(show));toggle.setAttribute('aria-label',show?'Masquer le mot de passe':'Afficher le mot de passe');
            toggle.innerHTML=icon(show?'eyeoff':'eye')+'<span>'+(show?'Masquer':'Afficher')+'</span>';
        });
        field.form?.addEventListener('submit',()=>{if(field.type==='text'){field.type='password';toggle.setAttribute('aria-pressed','false');toggle.setAttribute('aria-label','Afficher le mot de passe');toggle.innerHTML=icon('eye')+'<span>Afficher</span>';}});
    });
    const dates=new WeakMap();
    const formatDate=new Intl.DateTimeFormat('fr-FR',{dateStyle:'long'});
    const formatMonth=new Intl.DateTimeFormat('fr-FR',{month:'long',year:'numeric'});
    const formatDay=new Intl.DateTimeFormat('fr-FR',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
    const dateKey=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
    const parseDate=s=>{if(!/^\d{4}-\d{2}-\d{2}$/.test(s||''))return null;const [y,m,d]=s.split('-').map(Number);return new Date(y,m-1,d,12);};
    const today=dateKey(new Date());
    main.querySelectorAll('input[type=date]').forEach((field,i)=>{
        if(typeof HTMLDialogElement==='undefined'||typeof HTMLDialogElement.prototype.showModal!=='function'||field.disabled||field.readOnly)return;
        const wrap=document.createElement('div');wrap.className='sc-date-wrap';field.before(wrap);wrap.append(field);
        const trigger=button('Choisir une date',icon('calendar')+'<span></span>', 'sc-button sc-date-trigger');
        const dialog=document.createElement('dialog');dialog.className='sc-calendar';dialog.id='sc-calendar-'+i;dialog.setAttribute('aria-labelledby',dialog.id+'-title');
        dialog.innerHTML='<div class="sc-cal-heading"><h2 id="'+dialog.id+'-title">Choisir une date</h2></div><div class="sc-cal-nav"><strong class="sc-cal-month" aria-live="polite"></strong></div><div class="sc-cal-grid"></div><p class="sc-cal-hint">Sélectionnez un jour disponible.</p>';
        const close=button('Fermer le calendrier','×'),prev=button('Mois précédent',icon('left')),next=button('Mois suivant',icon('right'));
        dialog.querySelector('.sc-cal-heading').append(close);const nav=dialog.querySelector('.sc-cal-nav');nav.prepend(prev);nav.append(next);
        const grid=dialog.querySelector('.sc-cal-grid'),month=dialog.querySelector('.sc-cal-month');
        let view=parseDate(field.value)||parseDate(field.min)||new Date();
        const allowed=key=>!(field.min&&key<field.min)&&!(field.max&&key>field.max);
        function sync(){const date=parseDate(field.value);const label=date?formatDate.format(date):'Choisir une date';trigger.querySelector('span').textContent=label;trigger.setAttribute('aria-label','Date de visite : '+label);}
        function render(focusKey){
            const y=view.getFullYear(),m=view.getMonth(),first=new Date(y,m,1,12),last=new Date(y,m+1,0,12);
            month.textContent=formatMonth.format(first);grid.replaceChildren();
            ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'].forEach(w=>{const el=document.createElement('span');el.className='sc-cal-weekday';el.textContent=w;grid.append(el);});
            for(let j=0;j<(first.getDay()+6)%7;j++)grid.append(document.createElement('span'));
            for(let d=1;d<=last.getDate();d++){
                const date=new Date(y,m,d,12),key=dateKey(date),b=button(formatDay.format(date),String(d),'sc-cal-day');
                b.dataset.date=key;b.disabled=!allowed(key);b.setAttribute('aria-pressed',String(key===field.value));if(key===today)b.setAttribute('aria-current','date');
                b.addEventListener('click',()=>{field.value=key;sync();emit(field);dialog.close();});grid.append(b);
            }
            prev.disabled=!!field.min&&dateKey(new Date(y,m,0,12))<field.min;
            next.disabled=!!field.max&&dateKey(new Date(y,m+1,1,12))>field.max;
            if(focusKey){const target=grid.querySelector('[data-date="'+focusKey+'"]:not(:disabled)')||grid.querySelector('.sc-cal-day:not(:disabled)');target?.focus();}
        }
        function move(n){view=new Date(view.getFullYear(),view.getMonth()+n,1,12);render();}
        prev.addEventListener('click',()=>move(-1));next.addEventListener('click',()=>move(1));close.addEventListener('click',()=>dialog.close());
        grid.addEventListener('keydown',e=>{
            const current=e.target.closest('[data-date]');const offset={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[e.key];if(!current||!offset)return;
            e.preventDefault();const d=parseDate(current.dataset.date);d.setDate(d.getDate()+offset);const key=dateKey(d);if(!allowed(key))return;
            if(d.getMonth()!==view.getMonth()||d.getFullYear()!==view.getFullYear()){view=d;render(key);}else grid.querySelector('[data-date="'+key+'"]')?.focus();
        });
        function open(){view=parseDate(field.value)||parseDate(field.min)||new Date();render();if(!dialog.open){dialog.showModal();render(field.value||field.min||today);}}
        trigger.setAttribute('aria-haspopup','dialog');trigger.setAttribute('aria-controls',dialog.id);trigger.addEventListener('click',open);
        field.labels&&Array.from(field.labels).forEach(label=>label.addEventListener('click',e=>{e.preventDefault();open();}));
        dialog.addEventListener('close',()=>trigger.focus());
        field.addEventListener('change',sync);field.form?.addEventListener('reset',()=>setTimeout(sync));
        document.body.append(dialog);wrap.append(trigger);field.classList.add('sc-date-source');field.tabIndex=-1;field.setAttribute('aria-hidden','true');dates.set(field,trigger);sync();
    });
    const errors=new WeakMap();let count=0,pendingFocus=false;
    function message(field){
        const v=field.validity;
        if(v.valueMissing)return field.type==='checkbox'?'Cochez cette case pour continuer.':field.type==='date'?'Choisissez une date de visite.':'Ce champ est nécessaire.';
        if(v.typeMismatch&&field.type==='email')return 'Indiquez une adresse e-mail valide.';
        if(v.rangeUnderflow)return field.type==='date'?'Choisissez une date à partir du '+(parseDate(field.min)?formatDate.format(parseDate(field.min)):field.min)+'.':'La valeur minimale est '+field.min+'.';
        if(v.rangeOverflow)return field.type==='date'?'Choisissez une date autorisée.':'La valeur maximale est '+field.max+'.';
        if(v.tooShort)return 'Écrivez au moins '+field.minLength+' caractères.';
        if(v.tooLong)return 'Limitez votre réponse à '+field.maxLength+' caractères.';
        if(v.badInput||v.stepMismatch)return 'Indiquez une valeur valide.';
        return 'Vérifiez ce champ avant de continuer.';
    }
    function clear(field){
        const record=errors.get(field);if(!record)return;record.error.hidden=true;
        for(const target of record.targets){target.removeAttribute('aria-invalid');const ids=(target.getAttribute('aria-describedby')||'').split(/\s+/).filter(x=>x&&x!==record.error.id);if(ids.length)target.setAttribute('aria-describedby',ids.join(' '));else target.removeAttribute('aria-describedby');}
    }
    main.addEventListener('invalid',e=>{
        const field=e.target;if(!field.willValidate)return;e.preventDefault();
        let record=errors.get(field);
        if(!record){
            const target=dates.get(field)||field;const error=document.createElement('span');error.className='sc-field-error';error.id='sc-field-error-'+(++count);error.setAttribute('role','alert');
            const anchor=field.closest('.sc-stepper,.sc-password,.sc-date-wrap')|| (field.type==='checkbox'||field.type==='radio'?field.parentElement:field);
            anchor.after(error);record={error,targets:target===field?[field]:[field,target]};errors.set(field,record);
        }
        record.error.textContent=message(field);record.error.hidden=false;
        for(const target of record.targets){target.setAttribute('aria-invalid','true');const ids=new Set((target.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean));ids.add(record.error.id);target.setAttribute('aria-describedby',[...ids].join(' '));}
        if(!pendingFocus){pendingFocus=true;queueMicrotask(()=>{pendingFocus=false;const target=dates.get(field)||field;target.focus();});}
    },true);
    for(const event of ['input','change'])main.addEventListener(event,e=>{if(errors.has(e.target)&&e.target.validity.valid)clear(e.target);});
    main.addEventListener('reset',e=>{for(const field of e.target.elements||[])clear(field);});
})();
