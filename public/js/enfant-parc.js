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
            if (state === 'unknown') pending++;
            row.hidden = !(filter === 'all' || filter === 'ok' && state === 'ok' || filter === 'check' && state === 'unknown');
            if (!row.hidden) visible++;
        });
        result.textContent = !valid ? 'Entre une taille entre 50 et 220 cm.' : reached + ' seuil(s) indicatif(s) atteint(s) · ' + pending + ' à confirmer' + (visible ? '' : ' · Aucun résultat pour ce filtre.');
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
    let move = null;
    function button(label, fn, className = 'kp-chip') {
        const b = document.createElement('button'); b.type = 'button'; b.className = className; b.textContent = label;
        b.addEventListener('click', fn); return b;
    }
    function quiz(id) {
        move = null;
        const game = quizzes[id]; title.textContent = game.title;
        let index = 0, score = 0;
        function render() {
            body.replaceChildren();
            if (index >= game.questions.length) {
                status.textContent = 'Bravo ! Ton score : ' + score + ' / ' + game.questions.length + '.';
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
    function maze() {
        title.textContent = 'Le Labyrinthe du Minotaure';
        body.replaceChildren();
        const board = ['S001000','1101010','0001000','0111011','0000000','0111110','000100G'];
        let x = 0, y = 0, won = false;
        const info = document.createElement('p'); info.textContent = 'Utilise les flèches pour atteindre la sortie. Évite les murs !';
        const grid = document.createElement('div'); grid.className = 'kp-maze'; grid.setAttribute('aria-label','Labyrinthe à sept lignes et sept colonnes');
        const controls = document.createElement('div'); controls.className = 'kp-maze-controls';
        function render() {
            grid.replaceChildren();
            board.forEach((line, yy) => [...line].forEach((cell, xx) => {
                const el = document.createElement('span'); el.className = 'kp-maze-cell';
                if (cell === '1') el.classList.add('wall');
                if (cell === 'G') { el.classList.add('goal'); el.textContent = '★'; }
                if (x === xx && y === yy) { el.classList.add('player'); el.textContent = '●'; }
                el.setAttribute('aria-hidden','true'); grid.append(el);
            }));
        }
        move = (dx, dy) => {
            if (won) return;
            const nx = x + dx, ny = y + dy;
            if (nx < 0 || nx >= 7 || ny < 0 || ny >= 7 || board[ny][nx] === '1') { status.textContent = 'Un mur bloque ton chemin.'; return; }
            x = nx; y = ny; render();
            won = board[y][x] === 'G';
            status.textContent = won ? 'Bravo, tu as trouvé la sortie !' : 'Case : ligne ' + (y + 1) + ', colonne ' + (x + 1);
        };
        [['↑',0,-1],['←',-1,0],['↓',0,1],['→',1,0]].forEach(([name,dx,dy]) => controls.append(button(name, () => move(dx,dy))));
        controls.append(button('Recommencer', maze));
        body.append(info, grid, controls); status.textContent = 'Case : ligne 1, colonne 1'; render();
    }
    document.querySelectorAll('[data-kp-game]').forEach(b => b.addEventListener('click', () => {
        if (b.dataset.kpGame === 'maze') maze(); else quiz(b.dataset.kpGame);
        if (!dialog.open) dialog.showModal();
    }));
    dialog.addEventListener('keydown', e => {
        const direction = {ArrowUp:[0,-1],ArrowDown:[0,1],ArrowLeft:[-1,0],ArrowRight:[1,0]}[e.key];
        if (move && direction) { e.preventDefault(); move(...direction); }
    });
    dialog.addEventListener('close', () => { move = null; });
})();
