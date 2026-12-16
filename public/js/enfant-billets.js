
(() => {
    'use strict';
    const page=document.querySelector('[data-kt-page]');
    if(!page)return;
    const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
    if('IntersectionObserver' in window && typeof Element.prototype.animate==='function'){
        const observer=new IntersectionObserver(entries=>{
            for(const entry of entries){
                if(!entry.isIntersecting)continue;
                observer.unobserve(entry.target);
                if(motion.matches)continue;
                const isCard=entry.target.classList.contains('kt-plan');
                entry.target.animate([
                    {transform:isCard?'translateY(24px) scale(.96)':'translateY(14px)',opacity:.78},
                    {transform:isCard?'translateY(-5px) scale(1.012)':'translateY(-2px)',opacity:1,offset:.7},
                    {transform:'none',opacity:1}
                ],{duration:isCard?610:420,delay:isCard?(Array.from(entry.target.parentElement.children).indexOf(entry.target)%3)*75:0,easing:'cubic-bezier(.2,.7,.25,1)'});
            }
        },{threshold:.12});
        page.querySelectorAll('[data-kt-reveal]').forEach(el=>observer.observe(el));
    }
    const colors=['#FFDA50','#A7E5DF','#B6A0F4','#FFC0AE','#C4E3A8'];
    function pop(target){
        if(motion.matches)return;
        const rect=target.getBoundingClientRect();
        for(let i=0;i<12;i++){
            const angle=2*Math.PI*i/12;
            const distance=28+(i%3)*15;
            const p=document.createElement('span');
            p.className='kt-particle';
            p.setAttribute('aria-hidden','true');
            p.style.left=(rect.left+rect.width/2)+'px';
            p.style.top=(rect.top+rect.height/2)+'px';
            p.style.background=colors[i%colors.length];
            p.style.borderRadius=i%2?'50%':'2px';
            p.style.setProperty('--kt-x',Math.cos(angle)*distance+'px');
            p.style.setProperty('--kt-y',Math.sin(angle)*distance+'px');
            p.style.setProperty('--kt-r',(i*43)+'deg');
            document.body.append(p);
            setTimeout(()=>p.remove(),750);
        }
    }
    page.querySelectorAll('.kt-faq details').forEach(detail=>{
        detail.addEventListener('toggle',()=>{if(detail.open)pop(detail.querySelector('.kt-faq-toggle'));});
    });
    const hero=page.querySelector('a[href="#preparer-visite"]');
    hero?.addEventListener('click',()=>pop(hero));
})();
