(() => {
    'use strict';
    const form = document.getElementById('solaris-contact-form');
    if (!form || typeof form.requestSubmit !== 'function') return;
    const button = form.querySelector('button[type="submit"]');
    const label = form.querySelector('[data-contact-button-label]');
    const progress = form.querySelector('[data-contact-progress]');
    const status = form.querySelector('[data-contact-status]');
    const original = label.textContent;
    const simulated = form.dataset.simulated === 'true';
    const child = form.classList.contains('is-child');
    let state = 'idle';
    let timer = null;

    function reset() {
        clearTimeout(timer);
        state = 'idle';
        form.classList.remove('is-sending');
        form.removeAttribute('aria-busy');
        button.removeAttribute('aria-disabled');
        label.textContent = original;
        status.textContent = '';
        progress.hidden = true;
    }

    form.addEventListener('submit', event => {
        if (state === 'ready') {
            state = 'posting';
            return;
        }
        if (state !== 'idle') {
            event.preventDefault();
            return;
        }
        event.preventDefault();
        if (!form.reportValidity()) return;
        state = 'animating';
        form.classList.add('is-sending');
        button.setAttribute('aria-disabled', 'true');
        label.textContent = simulated ? 'Simulation en cours…' : 'Envoi en cours…';
        progress.hidden = false;
        status.textContent = simulated ? 'Préparation de la simulation…' : child ? 'Ton message prend son envol…' : 'Transmission de votre message…';
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        timer = setTimeout(() => {
            if (!form.reportValidity()) { reset(); return; }
            state = 'ready';
            form.requestSubmit(button);
            if (state === 'ready') reset();
        }, reduce ? 0 : child ? 700 : 550);
    });
    window.addEventListener('pageshow', reset);
})();
