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

    const dialog = document.getElementById('kp-game-dialog');
    const title = document.getElementById('kp-game-title');
    const body = document.getElementById('kp-game-body');
    const status = document.getElementById('kp-game-status');
    const quizzes = {
        gods: {title: 'Les Dieux de l’Olympe', questions: [
            ['Quel dieu est associé à la foudre ?', ['Zeus','Apollon','Poséidon'], 0],
            ['Qui règne sur les mers ?', ['Hadès','Poséidon','Hermès'], 1],
            ['Quel dieu est associé aux arts et à la lumière ?', ['Zeus','Hadès','Apollon'], 2]
        ]},
        animals: {title: 'Les Animaux mythologiques', questions: [
            ['Quelle créature est un cheval ailé ?', ['Pégase','Minotaure','Cerbère'], 0],
            ['Qui possède une tête de taureau ?', ['Pégase','Minotaure','Griffon'], 1],
            ['Quel animal garde les Enfers ?', ['Cerbère','Pégase','Hippocampe'], 0]
        ]}
    };
    function button(label, fn, className = 'kp-chip') {
        const b = document.createElement('button'); b.type = 'button'; b.className = className; b.textContent = label;
        b.addEventListener('click', fn); return b;
    }
    function quiz(id) {
        const game = quizzes[id]; title.textContent = game.title;
        let index = 0, score = 0;
        function render() {
            body.replaceChildren();
            if (index >= game.questions.length) {
                status.textContent = 'Bravo ! Ton score : ' + score + ' / ' + game.questions.length + '.';
                if (score === game.questions.length) document.dispatchEvent(new CustomEvent('solaris:badge', {detail:id}));
                body.append(button('Rejouer', () => quiz(id), 'kid-button'));
                return;
            }
            const [question, answers, correct] = game.questions[index];
            const q = document.createElement('p'); q.textContent = (index + 1) + '. ' + question;
            const list = document.createElement('div'); list.className = 'kp-answer-list';
            answers.forEach((answer, n) => list.append(button(answer, () => {
                if (n === correct) score++;
                status.textContent = n === correct ? 'Bonne réponse !' : 'La bonne réponse était : ' + answers[correct] + '.';
                index++; render();
            })));
            body.append(q, list);
        }
        status.textContent = ''; render();
    }
    document.querySelectorAll('[data-kp-game]').forEach(b => b.addEventListener('click', () => {
        if (!quizzes[b.dataset.kpGame]) return;
        quiz(b.dataset.kpGame);
        if (!dialog.open) dialog.showModal();
    }));
})();
