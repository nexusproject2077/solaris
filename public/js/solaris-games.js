
(() => {
'use strict';
const root=document.querySelector('[data-sg-game]');if(!root)return;
const game=root.dataset.sgGame,child=root.dataset.sgChild==='1', $=id=>document.getElementById(id);
const status=$('sg-status'), win=$('sg-win'), badge=$('sg-badge');let finished=false,run=0;
const symbols={
bolt:'<path fill="currentColor" stroke="none" d="M14 2 3 15h8l-1 7 11-13h-8z"/>',
lyre:'<path d="M5 3v8c0 12 14 12 14 0V3M5 7h14M9 7v12m3-12v14m3-14v12M8 22h8"/>',
trident:'<path d="M12 22V2M8 6l4-4 4 4M3 5v6c0 4 4 4 9 4s9 0 9-4V5M1 7l2-2 2 2m14 0 2-2 2 2"/>',
waves:'<path d="M2 6q3-5 7 0t7 0 6 0M2 12q3-5 7 0t7 0 6 0M2 18q3-5 7 0t7 0 6 0"/>',
sun:'<circle cx="12" cy="12" r="5"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2"/>',
minotaur:'<path d="M6 9Q1 8 2 2q2 5 7 5h6q5 0 7-5 1 6-4 7l-1 8-5 5-5-5Z"/><path d="M9 12h.01m6 0h.01M10 17h4"/>',
pegasus:'<path d="M5 21 9 11 3 9 1 3q6 5 12 4l3-4 5 6-2 5-5-1-3 8Z"/><path d="M8 8 5 5m10 4h.01"/>',
cerberus:'<path d="m2 3 5 3 5-4 5 4 5-3-2 10-4 3-4 6-4-6-4-3ZM7 6l1 10m9-10-1 10M10 12h.01m4 0h.01m-4 5h4"/>',
question:'<path d="M7 7a5 5 0 1 1 8 4c-3 2-3 3-3 5m0 4h.01"/>',
helmet:'<path d="M4 20v-9a8 8 0 0 1 16 0v9h-5v-7H9v7ZM12 3V1"/>'
};
function icon(name){return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+symbols[name]+'</svg>';}
let stopCelebration=()=>{};
function celebrate(final=false){
    stopCelebration();
    const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
    if(motion.matches)return;
    const canvas=document.createElement('canvas');
    canvas.className='sg-celebration';canvas.setAttribute('aria-hidden','true');
    const ctx=canvas.getContext('2d');if(!ctx)return;
    document.body.append(canvas);
    let w=0,h=0,raf=0,stopped=false;
    const particles=[],rockets=[];
    const colors=child?['#FFDA50','#A7E5DF','#B6A0F4','#FF906E','#7654C8','#26B9C1']:['#FFB511','#D49C3A','#BB5A39','#E7BF75','#8E4B30','#FFF3DC'];
    const rand=(a,b)=>a+Math.random()*(b-a);
    const color=()=>colors[Math.floor(Math.random()*colors.length)];
    function resize(){
        w=window.innerWidth;h=window.innerHeight;
        const ratio=Math.min(window.devicePixelRatio||1,2);
        canvas.width=Math.round(w*ratio);canvas.height=Math.round(h*ratio);
        ctx.setTransform(ratio,0,0,ratio,0,0);
    }
    function stop(){
        if(stopped)return;stopped=true;cancelAnimationFrame(raf);
        window.removeEventListener('resize',resize);
        window.removeEventListener('pagehide',stop);
        motion.removeEventListener?.('change',onMotion);
        canvas.remove();stopCelebration=()=>{};
    }
    function onMotion(e){if(e.matches)stop();}
    stopCelebration=stop;
    resize();window.addEventListener('resize',resize);window.addEventListener('pagehide',stop);
    motion.addEventListener?.('change',onMotion);
    const small=w<600, count=small?75:135;
    const duration=final?3400:2550;
    for(let i=0;i<count*(final?1.4:1);i++){
        const side=i%2?1:-1;
        particles.push({x:side<0?-15:w+15,y:rand(.45,.95)*h,vx:-side*rand(150,Math.min(w*.9,650)),vy:rand(-650,-180),g:400,drag:.36,life:rand(1.7,2.7),age:0,size:rand(5,11),spin:rand(-9,9),r:rand(0,6.28),color:color(),kind:i%6===0?'star':'paper'});
    }
    for(let i=0;i<(final?9:5);i++){
        const fraction=[.18,.79,.48,.30,.68,.12,.87,.43,.58][i];
        rockets.push({delay:i*.16,x:fraction,from:i%2?.92:.08,y:rand(.16,.60),travel:rand(.34,.55),color:color(),burst:false});
    }
    function burst(x,y,c){
        const n=small?26:44;
        for(let i=0;i<n;i++){
            const angle=i*2*Math.PI/n+rand(-.09,.09),speed=rand(65,235);
            particles.push({x,y,vx:Math.cos(angle)*speed,vy:Math.sin(angle)*speed,g:110,drag:1.05,life:rand(.7,1.3),age:0,size:rand(2,4.5),color:i%4===0?color():c,kind:'spark'});
        }
    }
    function star(size){
        ctx.beginPath();
        for(let i=0;i<8;i++){const a=i*Math.PI/4-Math.PI/2,r=i%2?size*.35:size;const x=Math.cos(a)*r,y=Math.sin(a)*r;i?ctx.lineTo(x,y):ctx.moveTo(x,y);}
        ctx.closePath();ctx.fill();
    }
    const began=performance.now();let last=began;
    function frame(now){
        if(stopped)return;
        const elapsed=(now-began)/1000,dt=Math.min(.05,Math.max(0,(now-last)/1000));last=now;
        ctx.clearRect(0,0,w,h);
        for(const r of rockets){
            const progress=(elapsed-r.delay)/r.travel;
            if(progress<0)continue;
            if(progress>=1){if(!r.burst){r.burst=true;burst(r.x*w,r.y*h,r.color);}continue;}
            const t=1-(1-progress)**2,x=(r.from+(r.x-r.from)*t)*w,y=(1.03+(r.y-1.03)*t)*h;
            ctx.globalAlpha=.85;ctx.strokeStyle=r.color;ctx.lineWidth=3;ctx.lineCap='round';
            ctx.beginPath();ctx.moveTo(x,y);ctx.lineTo(x-(r.x-r.from)*w*.035,y+(1.03-r.y)*h*.035);ctx.stroke();
            ctx.fillStyle=r.color;ctx.beginPath();ctx.arc(x,y,3.8,0,Math.PI*2);ctx.fill();
        }
        for(let i=particles.length-1;i>=0;i--){
            const p=particles[i];p.age+=dt;
            if(p.age>=p.life){particles.splice(i,1);continue;}
            p.vx*=Math.exp(-p.drag*dt);p.vy+=p.g*dt;p.x+=p.vx*dt;p.y+=p.vy*dt;
            ctx.globalAlpha=Math.min(1,(p.life-p.age)/.4,Math.max(0,(duration/1000-elapsed)/.35));ctx.fillStyle=p.color;
            if(p.kind==='spark'){
                ctx.strokeStyle=p.color;ctx.lineWidth=p.size;ctx.lineCap='round';ctx.beginPath();ctx.moveTo(p.x,p.y);ctx.lineTo(p.x-p.vx*.035,p.y-p.vy*.035);ctx.stroke();
            }else{
                ctx.save();ctx.translate(p.x,p.y);ctx.rotate(p.r+p.spin*p.age);
                if(p.kind==='star')star(p.size);else ctx.fillRect(-p.size*.5,-p.size*.7,p.size*Math.max(.2,Math.abs(Math.cos(p.age*8+p.r))),p.size*1.4);
                ctx.restore();
            }
        }
        ctx.globalAlpha=1;
        if(elapsed*1000>=duration){stop();return;}
        raf=requestAnimationFrame(frame);
    }
    raf=requestAnimationFrame(frame);
}
async function complete(success,copy){
 if(finished)return;finished=true;const thisRun=run;
 win.hidden=false;$('sg-win-title').textContent=success?(child?'Défi réussi !':'Défi accompli !'):(child?'Bien essayé !':'Votre résultat');
 $('sg-win-copy').textContent=copy;$('sg-win-title').focus();badge.textContent='';
 if(!success)return;celebrate(true);
 if(!child)return;
 if(!root.dataset.familyActive){badge.textContent='Un carnet est nécessaire pour collectionner les badges.';return;}
 badge.textContent='Enregistrement du badge…';
 const data=new FormData();for(const [k,v] of Object.entries({_token:root.dataset.badgeToken,action:'badge',profile:root.dataset.familyActive,item:game}))data.set(k,v);
 try{const res=await fetch(root.dataset.badgeUrl,{method:'POST',body:data,credentials:'same-origin',headers:{Accept:'application/json'}});const result=await res.json();if(!res.ok||!result.ok)throw Error();if(run===thisRun)badge.textContent='Badge enregistré : '+result.badge+' !';}catch{if(run===thisRun)badge.textContent='Badge non enregistré. Une nouvelle partie permet de réessayer.';}
}
function reset(){stopCelebration();run++;finished=false;win.hidden=true;status.textContent='';badge.textContent='';}
if(game==='maze'){
 const svg=$('sg-maze'),NS='http://www.w3.org/2000/svg',C=13,R=8,SX=46,SY=40,X=26,Y=35;
 const cells=Array.from({length:C*R},()=>[true,true,true,true]);
 const dirs=[[0,-1],[1,0],[0,1],[-1,0]];
 let seed=301;function rnd(){seed=(seed*1664525+1013904223)>>>0;return seed/4294967296;}
 const seen=new Set([0]),stack=[0];
 while(stack.length){const p=stack.at(-1),x=p%C,y=Math.floor(p/C),opts=[];dirs.forEach(([dx,dy],d)=>{const a=x+dx,b=y+dy,n=b*C+a;if(a>=0&&a<C&&b>=0&&b<R&&!seen.has(n))opts.push([d,n]);});if(!opts.length){stack.pop();continue;}const [d,n]=opts[Math.floor(rnd()*opts.length)];cells[p][d]=false;cells[n][(d+2)%4]=false;seen.add(n);stack.push(n);}
 let pos=0,trail=[0],moves=0;
 function el(tag,attrs){const n=document.createElementNS(NS,tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,v);return n;}
 function center(p){return [X+(p%C+.5)*SX,Y+(Math.floor(p/C)+.5)*SY];}
 let walls='';const line=(x,y,x2,y2)=>{walls+='M'+x+' '+y+'L'+x2+' '+y2;};
 cells.forEach((w,p)=>{const x=X+p%C*SX,y=Y+Math.floor(p/C)*SY;if(w[0])line(x,y,x+SX,y);if(w[3]&&p!==0)line(x,y,x,y+SY);if(p%C===C-1&&p!==C*R-1)line(x+SX,y,x+SX,y+SY);if(Math.floor(p/C)===R-1)line(x,y+SY,x+SX,y+SY);});
 svg.append(el('path',{d:walls,fill:'none',stroke:'currentColor','stroke-width':3.5,'stroke-linecap':'round','stroke-linejoin':'round'}));
 const end=center(C*R-1),start=center(0);svg.append(el('circle',{cx:end[0],cy:end[1],r:12,fill:'#A7E5DF',stroke:'currentColor','stroke-width':1.5}));svg.append(el('path',{d:'M'+(end[0]-5)+' '+end[1]+'l4 4 7-8',stroke:'currentColor',fill:'none','stroke-width':2,'stroke-linecap':'round'}));
 svg.append(el('path',{d:'M3 '+start[1]+'h13m-5-5 5 5-5 5',stroke:'currentColor',fill:'none','stroke-width':2}));
 const thread=el('polyline',{fill:'none',stroke:'#C78913','stroke-width':4.5,'stroke-dasharray':'1 8','stroke-linecap':'round'}),player=el('circle',{r:11,fill:'#FFDA50',stroke:'currentColor','stroke-width':2});svg.append(thread,player);
 const controls=[...root.querySelectorAll('[data-move]')];
 function draw(){thread.setAttribute('points',trail.map(p=>center(p).join(',')).join(' '));const [x,y]=center(pos);player.setAttribute('cx',x);player.setAttribute('cy',y);svg.setAttribute('aria-label','Labyrinthe. Ligne '+(Math.floor(pos/C)+1)+', colonne '+(pos%C+1)+'. Sortie en bas à droite.');}
 function move(d){if(finished)return;const [dx,dy]=dirs[d],x=pos%C+dx,y=Math.floor(pos/C)+dy;if(cells[pos][d]||x<0||x>=C||y<0||y>=R){status.textContent=child?'Oups, un mur ! Une autre direction est possible.':'Un mur bloque ce passage.';return;}pos=y*C+x;moves++;const index=trail.indexOf(pos);if(index>=0)trail=trail.slice(0,index+1);else trail.push(pos);status.textContent=(child?'Bravo ! Mission en cours.':'Déplacement effectué.')+' · '+moves+' pas';draw();if(pos===C*R-1){controls.forEach(b=>b.disabled=true);complete(true,child?'Sortie trouvée en '+moves+' pas !':'Vous avez atteint la sortie en '+moves+' déplacements.');}}
 const directions={up:0,right:1,down:2,left:3};controls.forEach(b=>b.addEventListener('click',()=>move(directions[b.dataset.move])));
 document.addEventListener('keydown',e=>{if(e.altKey||e.ctrlKey||e.metaKey||finished||!e.key.startsWith('Arrow'))return;const d=directions[e.key.slice(5).toLowerCase()];if(d===undefined)return;e.preventDefault();move(d);});
 let touch=null;svg.addEventListener('pointerdown',e=>{touch=[e.clientX,e.clientY];});svg.addEventListener('pointerup',e=>{if(!touch)return;const x=e.clientX-touch[0],y=e.clientY-touch[1];touch=null;if(Math.max(Math.abs(x),Math.abs(y))<25)return;move(Math.abs(x)>Math.abs(y)?(x>0?1:3):(y>0?2:0));});svg.style.touchAction='none';
 function restart(){reset();pos=0;trail=[0];moves=0;controls.forEach(b=>b.disabled=false);draw();}
 $('sg-reset').addEventListener('click',restart);$('sg-replay').addEventListener('click',restart);draw();
}else{
const data={
gods:[
 ['Poséidon · Dieu des mers','waves','Quel objet aide Poséidon à commander aux vagues ?','Quel symbole appartient à Poséidon ?',[['La foudre','bolt'],['La lyre','lyre'],['Le trident','trident']],2,'Cherche un objet qui a trois pointes.'],
 ['Zeus · Roi des dieux','bolt','Avec quoi Zeus fait-il gronder le ciel ?','Quel attribut symbolise Zeus ?',[['La foudre','bolt'],['Le trident','trident'],['Le casque','helmet']],0,'Il illumine le ciel pendant les orages.'],
 ['Apollon · Dieu des arts','sun','De quel instrument joue Apollon ?','Quel instrument est associé à Apollon ?',[['Le trident','trident'],['La lyre','lyre'],['La foudre','bolt']],1,'C’est un instrument à cordes.']
],
animals:[
 ['Devinette · Les créatures','question','J’ai des ailes et je galope dans le ciel. Qui suis-je ?','Quel cheval ailé est né du sang de Méduse ?',[['Le Minotaure','minotaur'],['Pégase','pegasus'],['Cerbère','cerberus']],1,'Cette créature a des ailes !'],
 ['Devinette · Le labyrinthe','question','J’ai une tête de taureau et je vis dans un labyrinthe. Qui suis-je ?','Quelle créature habite le labyrinthe de Cnossos ?',[['Cerbère','cerberus'],['Pégase','pegasus'],['Le Minotaure','minotaur']],2,'Thésée l’a affronté à Cnossos.'],
 ['Devinette · Les Enfers','question','Je garde les Enfers et j’ai trois têtes. Qui suis-je ?','Quel chien garde l’entrée des Enfers ?',[['Cerbère','cerberus'],['Le Minotaure','minotaur'],['Pégase','pegasus']],0,'C’est un chien à trois têtes.']
]}[game];
let index=0,score=0,selected=-1,checked=false;
const answers=$('sg-answers'),validate=$('sg-validate');
function render(){const [topic,symbol,qChild,qAdult,choices,,hint]=data[index];selected=-1;checked=false;status.textContent='';$('sg-count').textContent='QUESTION '+(index+1)+' / '+data.length;$('sg-topic').textContent=topic;$('sg-question').textContent=child?qChild:qAdult;$('sg-question-icon').innerHTML=icon(symbol);$('sg-hint').textContent=hint;root.querySelectorAll('.sg-progress i').forEach((el,i)=>el.classList.toggle('is-filled',i<=index));answers.replaceChildren();choices.forEach(([text,sym],n)=>{const b=document.createElement('button');b.type='button';b.className='sg-answer';b.setAttribute('aria-pressed','false');const s=document.createElement('span');s.className='sg-answer-icon';s.innerHTML=icon(sym);const t=document.createElement('span');t.textContent=text;const k=document.createElement('span');k.className='sg-answer-key';k.textContent='ABC'[n];b.append(s,t,k);b.addEventListener('click',()=>{if(checked||finished)return;selected=n;[...answers.children].forEach((el,i)=>el.setAttribute('aria-pressed',String(i===n)));validate.disabled=false;});answers.append(b);});validate.disabled=true;validate.textContent='Valider ma réponse';}
validate.addEventListener('click',()=>{if(finished||selected<0)return;if(checked){index++;if(index===data.length){validate.disabled=true;complete(score===data.length,'Score : '+score+' / '+data.length+'. '+(score===data.length?'Toutes les réponses sont correctes !':'Une nouvelle partie permet d’améliorer le score.'));return;}render();return;}checked=true;const correct=data[index][5];if(selected===correct){score++;celebrate();}[...answers.children].forEach((b,i)=>{b.disabled=true;if(i===correct)b.classList.add('is-correct');else if(i===selected)b.classList.add('is-wrong');});status.textContent=selected===correct?'Bonne réponse !':'La bonne réponse était : '+data[index][4][correct][0]+'.';validate.textContent=index===data.length-1?'Voir mon résultat →':'Question suivante →';});
$('sg-replay').addEventListener('click',()=>{reset();index=0;score=0;render();});render();
}
})();
