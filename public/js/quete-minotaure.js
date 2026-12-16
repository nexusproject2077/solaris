(() => {
    'use strict';
    const dialog = document.getElementById('solaris-minotaure-quest');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const play = dialog.querySelector('[data-quest-play]');
    const win = dialog.querySelector('[data-quest-win]');
    const feedback = dialog.querySelector('[data-quest-feedback]');
    const title = document.getElementById('solaris-quest-title');
    const winTitle = document.getElementById('solaris-quest-win-title');
    const child = dialog.classList.contains('solaris-quest--child');
    let trigger = null;
    let confettiTimer = null;

    function clearConfetti() {
        clearTimeout(confettiTimer);
        dialog.querySelectorAll('.solaris-quest-confetti').forEach(layer => layer.remove());
    }

    function reset() {
        clearConfetti();
        dialog.classList.remove('is-success');
        play.hidden = false;
        win.hidden = true;
        feedback.textContent = '';
        dialog.setAttribute('aria-labelledby', title.id);
    }

    function celebrate() {
        if (!child || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const layer = document.createElement('span');
        layer.className = 'solaris-quest-confetti';
        layer.setAttribute('aria-hidden', 'true');
        const colors = ['#FFDA50', '#B6A0F4', '#FFF3DC', '#FFC0AE', '#25183F'];
        for (let i = 0; i < 18; i++) {
            const particle = document.createElement('i');
            const angle = i * Math.PI * 2 / 18;
            const distance = 55 + (i % 5) * 13;
            particle.style.setProperty('--quest-x', Math.round(Math.cos(angle) * distance) + 'px');
            particle.style.setProperty('--quest-y', Math.round(Math.sin(angle) * distance) + 'px');
            particle.style.setProperty('--quest-spin', (i % 2 ? 1 : -1) * (90 + i * 19) + 'deg');
            particle.style.backgroundColor = colors[i % colors.length];
            layer.appendChild(particle);
        }
        dialog.appendChild(layer);
        confettiTimer = setTimeout(clearConfetti, 950);
    }

    document.querySelectorAll('[data-solaris-quest]').forEach(button => {
        button.addEventListener('click', () => {
            if (dialog.open) return;
            trigger = button;
            reset();
            dialog.showModal();
            title.focus();
        });
    });

    dialog.querySelector('[data-quest-choice="wrong"]').addEventListener('click', () => {
        feedback.textContent = child ? 'Oh non, c’est une impasse ! Cherche la porte avec le fil doré.' : 'Cette porte mène à une impasse. Observez le fil doré et réessayez.';
    });

    dialog.querySelector('[data-quest-choice="right"]').addEventListener('click', () => {
        play.hidden = true;
        win.hidden = false;
        dialog.classList.add('is-success');
        dialog.setAttribute('aria-labelledby', winTitle.id);
        winTitle.focus();
        celebrate();
        if (child) document.dispatchEvent(new CustomEvent('solaris:badge', {detail:'maze'}));
    });

    dialog.querySelectorAll('[data-quest-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => {
        reset();
        trigger?.focus();
        trigger = null;
    });
})();
