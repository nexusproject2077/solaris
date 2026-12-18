// Test du comportement de l'aperçu sans navigateur ni dépendance npm.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const nodes = Object.fromEntries(['[data-quote-subtotal]', '[data-quote-discount]', '[data-quote-total]', '[data-quote-error]', '[type="submit"]'].map(selector => [selector, {}]));
const inputs = {nb_adultes: {valueAsNumber: 1}, nb_enfants: {valueAsNumber: 0}};
let update;
const form = {
    elements: {namedItem: name => inputs[name]},
    dataset: {adultCents: '1500', childCents: '900', available: '10', ratio: '4', groupThreshold: '4', groupPercent: '15', maxPerCategory: '100'},
    querySelector: selector => nodes[selector],
    addEventListener: (event, callback) => { if (event === 'input') update = callback; }
};
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../public/js/reservation-quote.js'), 'utf8'), {
    document: {querySelector: () => form}, window: {addEventListener() {}}, Intl
});
const value = key => nodes[key].textContent.replace(/\s/g, '');
assert.equal(value('[data-quote-total]'), '15,00€');
inputs.nb_adultes.valueAsNumber = 2;
inputs.nb_enfants.valueAsNumber = 2;
update();
assert.equal(value('[data-quote-subtotal]'), '48,00€');
assert.equal(value('[data-quote-discount]'), '−7,20€');
assert.equal(value('[data-quote-total]'), '40,80€');
inputs.nb_adultes.valueAsNumber = 3;
inputs.nb_enfants.valueAsNumber = 8;
update();
assert.equal(nodes['[type="submit"]'].disabled, true);
assert.match(nodes['[data-quote-error]'].textContent, /places/);
inputs.nb_adultes.valueAsNumber = 1;
inputs.nb_enfants.valueAsNumber = 5;
update();
assert.match(nodes['[data-quote-error]'].textContent, /limite/);
inputs.nb_enfants.valueAsNumber = 3;
update();
assert.equal(nodes['[type="submit"]'].disabled, false);
assert.equal(value('[data-quote-total]'), '35,70€');
console.log('OK : aperçu du tarif, remise, capacité et ratio.');
