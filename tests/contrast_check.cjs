// Vérification reproductible des couples utilisés dans les zones corrigées.
// Le fond d’une image est majoré par un pixel blanc sous le voile : cas défavorable.
const assert = require('node:assert/strict');
const rgb = hex => hex.slice(1).match(/../g).map(x => parseInt(x, 16));
const luminosite = hex => rgb(hex).map(x => x / 255).map(x => x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4)
    .reduce((sum, x, i) => sum + x * [0.2126, 0.7152, 0.0722][i], 0);
const ratio = (fg, bg) => (Math.max(luminosite(fg), luminosite(bg)) + 0.05) / (Math.min(luminosite(fg), luminosite(bg)) + 0.05);
const voile = (hex, opacity) => '#' + rgb(hex).map(v => Math.round(v * opacity + 255 * (1 - opacity)).toString(16).padStart(2, '0')).join('');
const couples = [
    ['Terre cuite sur sable', '#913F28', '#F7E9C9'],
    ['Bouton terre cuite', '#FFF9EF', '#913F28'],
    ['Bouton terre foncée', '#FFF9EF', '#843721'],
    ['Bouton adulte', '#4A2511', '#FFB511'],
    ['Bouton enfant', '#25183F', '#FFDA50'],
    ['Fond enfant', '#25183F', '#FFF3DC'],
    ['Hero adulte blanc', '#FFF9EF', voile('#24170F', 0.76)],
    ['Hero adulte doré', '#FFE08A', voile('#24170F', 0.76)],
    ['Bannière attraction blanc', '#FFF9ED', voile('#18130F', 0.78)],
    ['Bannière attraction doré', '#FFDF9A', voile('#18130F', 0.78)],
    ['Moments', '#FFF1D8', voile('#140C08', 0.78)],
    ['Accent Nil', '#86521D', '#F7E9C9'],
    ['Accent Neptune', '#1F6470', '#F7E9C9'],
    ['Accent enfant', '#56318A', '#FFF3DC'],
    ['Erreur billetterie', '#982C29', '#FFE0D2'],
    ['Texte blanc gestionnaire', '#FFFFFF', '#25183F'],
    ['Bouton gestionnaire', '#25183F', '#FFDA50'],
    ['Date spectacle', '#FFFFFF', '#165E9E'],
    ['Erreur réservation', '#721C24', '#F8D7DA'],
];
for (const [label, fg, bg] of couples) {
    const value = ratio(fg, bg);
    console.log(label + ' : ' + fg + ' / ' + bg + ' = ' + value.toFixed(2) + ':1');
    assert.ok(value >= 4.5, label + ' insuffisant');
}
console.log('OK : couples de couleurs >= 4,5:1.');
