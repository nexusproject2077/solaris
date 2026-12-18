(() => {
    'use strict';
    const form = document.querySelector('[data-reservation-quote]');
    if (!form) return;
    const adults = form.elements.namedItem('nb_adultes');
    const children = form.elements.namedItem('nb_enfants');
    const subtotal = form.querySelector('[data-quote-subtotal]');
    const discount = form.querySelector('[data-quote-discount]');
    const total = form.querySelector('[data-quote-total]');
    const error = form.querySelector('[data-quote-error]');
    const button = form.querySelector('[type="submit"]');
    const format = new Intl.NumberFormat('fr-FR', {style: 'currency', currency: 'EUR'});
    const money = cents => format.format(cents / 100);
    const data = Object.fromEntries(Object.entries(form.dataset).map(([key, value]) => [key, Number(value)]));

    // L'aperçu reprend les mêmes entiers en centimes et le même arrondi que PHP.
    function update() {
        const a = adults.valueAsNumber;
        const c = children.valueAsNumber;
        let message = '';
        if (!Number.isInteger(a) || !Number.isInteger(c) || a < 1 || c < 0 || a > data.maxPerCategory || c > data.maxPerCategory) {
            message = 'Indiquez un nombre valide de participants avec au moins un adulte.';
        } else if (c > a * data.ratio) {
            message = 'Le nombre d’enfants par adulte dépasse la limite de ce créneau.';
        } else if (a + c > data.available) {
            message = 'Il ne reste pas suffisamment de places.';
        }
        error.textContent = message;
        error.hidden = !message;
        button.disabled = Boolean(message);
        if (message) {
            subtotal.textContent = discount.textContent = total.textContent = '—';
            return;
        }

        const gross = a * data.adultCents + c * data.childCents;
        const reduction = a + c >= data.groupThreshold ? Math.floor((gross * data.groupPercent + 50) / 100) : 0;
        subtotal.textContent = money(gross);
        discount.textContent = '−' + money(reduction);
        total.textContent = money(gross - reduction);
    }

    form.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
})();
