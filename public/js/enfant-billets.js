(() => {
    'use strict';
    const form = document.getElementById('kt-form');
    if (!form) return;
    const plans = {day:['Billet journée',39],season:['Pass saison',99],family:['Pass famille',119],group:['Pass groupe',31],fast:['Fast Pass + billet journée',19],stay:['Pass séjour',65],night:['Pass nocturne',25]};
    const extras = {parking:['Parking',8],fast:['Fast Pass',19],meal:['Restauration',16],vip:['Expérience VIP',59]};
    const plan = document.getElementById('kt-plan');
    const adults = document.getElementById('kt-adults');
    const children = document.getElementById('kt-children');
    const choices = [...form.querySelectorAll('input[name="options[]"]')];
    const euros = n => new Intl.NumberFormat('fr-FR',{style:'currency',currency:'EUR',maximumFractionDigits:0}).format(n);
    const set = (id,v) => { document.getElementById(id).textContent = v; };
    function update() {
        const a = Number(adults.value), c = Number(children.value), count = a + c, p = plan.value;
        const date = form.querySelector('input[name="visit_date"]:checked');
        const valid = adults.checkValidity() && children.checkValidity() && Number.isInteger(a) && Number.isInteger(c);
        const error = !valid ? 'Vérifie les quantités (1 à 30 adultes et 0 à 30 enfants).' :
            p === 'family' && (a !== 2 || c !== 2) ? 'Le pass famille nécessite exactement 2 adultes et 2 enfants.' :
            p === 'group' && count < 10 ? 'Le pass groupe nécessite au moins 10 visiteurs.' : !date ? 'Choisis une date.' : '';
        const totalBase = p === 'day' ? a*39+c*29 : p === 'family' ? 119 : p === 'fast' ? a*39+c*29+count*19 : count*plans[p][1];
        let total = totalBase;
        const list = document.getElementById('kt-summary-options');
        list.replaceChildren();
        choices.forEach(input => {
            if (input.value === 'fast') { input.disabled = p === 'fast'; if (input.disabled) input.checked = false; }
            if (!input.checked || input.disabled) return;
            const [label, price] = extras[input.value], amount = price*(input.value === 'parking' ? 1 : count);
            total += amount;
            const li = document.createElement('li'); li.textContent = label+' · '+euros(amount); list.append(li);
        });
        document.querySelectorAll('[data-kt-card]').forEach(card => card.classList.toggle('is-selected',card.dataset.ktCard===p));
        document.querySelectorAll('[data-kt-select]').forEach(button => button.setAttribute('aria-pressed',String(button.dataset.ktSelect===p)));
        set('kt-summary-plan',plans[p][0]); set('kt-summary-adults',adults.value); set('kt-summary-children',children.value);
        if(date) set('kt-summary-date',new Intl.DateTimeFormat('fr-FR',{dateStyle:'full',timeZone:'UTC'}).format(new Date(date.value+'T12:00:00Z')));
        set('kt-total',error ? '—' : euros(total)); set('kt-validation',error);
        document.getElementById('kt-submit').disabled = !!error;
    }
    function choose(id) {
        plan.value = id;
        if(id==='family'){adults.value=2;children.value=2;}
        if(id==='group' && Number(adults.value)+Number(children.value)<10){adults.value=Math.max(1,10-Number(children.value));}
        update();
    }
    document.querySelectorAll('[data-kt-select]').forEach(button=>button.addEventListener('click',()=>{choose(button.dataset.ktSelect);document.getElementById('reservation-enfant').scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});}));
    document.querySelectorAll('[data-kt-count]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById('kt-'+button.dataset.ktCount);input.value=Math.max(Number(input.min),Math.min(Number(input.max),(Number(input.value)||0)+Number(button.dataset.step)));update();}));
    plan.addEventListener('change',()=>choose(plan.value));
    form.addEventListener('input',update);form.addEventListener('change',update);
    update();
    if(document.querySelector('.kt-message')) document.getElementById('reservation-enfant').scrollIntoView();
})();
