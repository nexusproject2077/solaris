(() => {
    'use strict';
    const height = document.getElementById('kp-height');
    const rows = [...document.querySelectorAll('[data-kp-min]')];
    const filters = [...document.querySelectorAll('[data-kp-filter]')];
    const result = document.getElementById('kp-size-status');
    let filter = 'all';
    function refresh() {
        const value = Number(height.value);
        const valid = height.value !== '' && value >= 50 && value <= 220;
        let reached = 0, pending = 0, visible = 0;
        rows.forEach(row => {
            const min = row.dataset.kpMin;
            const state = min === '' || !valid ? 'unknown' : value >= Number(min) ? 'ok' : 'low';
            row.dataset.state = state;
            const label = row.querySelector('[data-kp-result-text]');
            label.textContent = min === '' ? 'Conditions d’accès à confirmer' :
                !valid ? 'Seuil indicatif : ' + min + ' cm' :
                state === 'ok' ? 'Seuil indicatif atteint (' + min + ' cm)' : 'Seuil indicatif non atteint (' + min + ' cm)';
            if (state === 'ok') reached++;
            if (state !== 'ok') pending++;
            row.hidden = !(filter === 'all' || filter === 'ok' && state === 'ok' || filter === 'check' && state !== 'ok');
            if (!row.hidden) visible++;
        });
        result.textContent = !valid ? 'Indique ta taille entre 50 et 220 cm pour découvrir les résultats.' : reached + ' attraction(s) à ta taille · ' + pending + ' à vérifier avec un adulte' + (visible ? '' : ' · Aucun résultat pour ce filtre.');
    }
    height.addEventListener('input', refresh);
    document.querySelectorAll('[data-kp-step]').forEach(button => button.addEventListener('click', () => {
        height.value = Math.max(50, Math.min(220, (Number(height.value) || 120) + Number(button.dataset.kpStep)));
        refresh();
    }));
    filters.forEach(button => button.addEventListener('click', () => {
        filter = button.dataset.kpFilter;
        filters.forEach(b => b.setAttribute('aria-pressed', String(b === button)));
        refresh();
    }));
    refresh();

})();
