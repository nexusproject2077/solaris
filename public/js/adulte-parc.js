
(() => {
 const root=document.querySelector('[data-adult-park]');if(!root)return;
 const input=root.querySelector('[data-ap-height]'),items=[...root.querySelectorAll('[data-ap-min]')],filters=[...root.querySelectorAll('[data-ap-filter]')],result=root.querySelector('[data-ap-result]');
 let filter='all';
 function update(){
  const height=input.valueAsNumber,valid=Number.isFinite(height)&&height>=60&&height<=220;let count=0,ok=0;
  for(const item of items){const visible=filter==='all'||item.dataset.apType===filter;item.hidden=!visible;const min=item.dataset.apMin?Number(item.dataset.apMin):null;const eligible=valid&&min!==null&&height>=min;item.classList.toggle('is-ok',eligible);item.classList.toggle('is-short',valid&&min!==null&&!eligible);item.querySelector('.ap-height-status').textContent=min===null?'À vérifier':!valid?min+' cm min.':eligible?'Taille suffisante':min+' cm min.';if(visible){count++;if(eligible)ok++;}}
  result.textContent=valid?ok+' attraction(s) avec un seuil de taille atteint · '+count+' résultat(s)':'Saisissez une taille entre 60 et 220 cm.';
 }
 root.querySelectorAll('[data-ap-step]').forEach(b=>b.addEventListener('click',()=>{input.value=Math.max(60,Math.min(220,(Number.isFinite(input.valueAsNumber)?input.valueAsNumber:120)+Number(b.dataset.apStep)));update();}));
 input.addEventListener('input',update);input.addEventListener('change',()=>{if(Number.isFinite(input.valueAsNumber))input.value=Math.max(60,Math.min(220,input.valueAsNumber));update();});
 filters.forEach(b=>b.addEventListener('click',()=>{filter=b.dataset.apFilter;filters.forEach(x=>x.setAttribute('aria-pressed',String(x===b)));update();}));update();
 const motion=matchMedia('(prefers-reduced-motion: reduce)');
 if('IntersectionObserver' in window&&typeof Element.prototype.animate==='function'){
  const observer=new IntersectionObserver(entries=>{for(const e of entries){if(!e.isIntersecting)continue;observer.unobserve(e.target);if(motion.matches)continue;e.target.animate([{opacity:.55,transform:'translateY(19px)'},{opacity:1,transform:'none'}],{duration:570,easing:'cubic-bezier(.16,1,.3,1)'});}},{threshold:.14});
  root.querySelectorAll('[data-ap-reveal]').forEach(el=>observer.observe(el));
 }
})();
