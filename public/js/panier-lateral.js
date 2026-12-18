(() => {
    'use strict';
    const drawer = document.getElementById('solaris-cart-drawer');
    const content = document.getElementById('solaris-cart-content');
    if (!drawer || !content || typeof drawer.showModal !== 'function') return;
    let pending, trigger;
    document.querySelectorAll('[data-solaris-cart]').forEach(link => {
        link.addEventListener('click', async event => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            trigger = link;
            if (pending) pending.abort();
            const controller = new AbortController();
            pending = controller;
            content.setAttribute('aria-busy', 'true');
            content.textContent = 'Chargement du panier…';
            if (!drawer.open) drawer.showModal();
            try {
                const response = await fetch(drawer.dataset.source, {credentials: 'same-origin', cache: 'no-store', signal: controller.signal});
                if (!response.ok || response.redirected) throw new Error('Panier indisponible');
                const html = await response.text();
                if (pending === controller && drawer.open) content.innerHTML = html;
            } catch (error) {
                if (error.name === 'AbortError' || pending !== controller) return;
                const fallback = document.createElement('a');
                fallback.href = link.href;
                fallback.className = 'drawer-button';
                fallback.textContent = 'Ouvrir mon panier →';
                const message = document.createElement('p');
                message.textContent = 'Le panier n’a pas pu être chargé. Vous pouvez l’ouvrir directement.';
                content.replaceChildren(message, fallback);
            } finally {
                if (pending === controller) content.setAttribute('aria-busy', 'false');
            }
        });
    });
    drawer.querySelector('[data-drawer-close]').addEventListener('click', () => drawer.close());
    drawer.addEventListener('click', event => {
        if (event.target !== drawer) return;
        const rect = drawer.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) drawer.close();
    });
    drawer.addEventListener('close', () => {
        if (pending) pending.abort();
        pending = null;
        content.setAttribute('aria-busy', 'false');
        trigger?.focus();
    });
})();
