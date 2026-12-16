(() => {
    const strip = document.querySelector('[data-family-active]');
    if (!strip) return;
    const status = strip.querySelector('[data-family-status]');
    async function send(url, data) {
        const response = await fetch(url, {method:'POST', body:data, credentials:'same-origin', headers:{Accept:'application/json'}});
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.error || 'Action indisponible.');
        return result;
    }
    let busy = false;
    document.querySelectorAll('[data-family-favorite]').forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        busy = true;
        const button = form.querySelector('button');
        button.setAttribute('aria-busy','true');
        try {
            const result = await send(form.action, new FormData(form));
            button.setAttribute('aria-pressed',String(result.saved));
            button.querySelector('span').textContent = result.saved ? '♥' : '♡';
            button.querySelector('[data-favorite-label]').textContent = result.saved ? 'Dans mon carnet' : 'Ajouter à mon carnet';
            strip.querySelector('[data-family-count]').textContent = result.count;
            status.textContent = result.saved ? 'Ton envie est dans le carnet !' : 'Envie retirée.';
            button.classList.remove('family-pop'); void button.offsetWidth; button.classList.add('family-pop');
        } catch(error) { status.textContent = error.message || 'Impossible de modifier le carnet.'; }
        finally { busy = false; button.removeAttribute('aria-busy'); }
    }));
    document.addEventListener('solaris:badge', async event => {
        const dialog = document.querySelector('dialog[open]');
        const target = dialog?.querySelector('[data-quest-win]') || dialog?.querySelector('#kp-game-body');
        const announce = message => {
            if (!target) { status.textContent = message; return; }
            let note = target.querySelector('[data-badge-result]');
            if (!note) { note = document.createElement('p'); note.dataset.badgeResult = ''; note.setAttribute('role','status'); target.append(note); }
            note.textContent = message;
        };
        if (!strip.dataset.familyActive) { announce('Crée ton carnet pour collectionner tes badges !'); return; }
        const data = new FormData(); data.set('_token',strip.dataset.badgeToken); data.set('action','badge'); data.set('profile',strip.dataset.familyActive); data.set('item',event.detail);
        try {
            const result = await send(strip.dataset.badgeUrl,data);
            announce('★ Badge enregistré : '+result.badge+' !');
            document.querySelectorAll('[data-kp-earned]').forEach(label => {
                if (label.dataset.kpEarned === event.detail) { label.textContent = '★ Badge gagné !'; label.classList.add('is-earned'); }
            });
        }
        catch { announce('Impossible d’enregistrer le badge. Réessaie plus tard.'); }
    });
})();
