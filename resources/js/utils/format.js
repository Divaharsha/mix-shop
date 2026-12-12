const money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2, minimumFractionDigits: 0 });

export function formatMoney(value) {
    return money.format(Number(value || 0));
}

export function formatDate(iso, locale = 'en', withTime = false) {
    if (!iso) return '';
    const options = { day: 'numeric', month: 'short', year: 'numeric' };
    if (withTime) Object.assign(options, { hour: '2-digit', minute: '2-digit' });
    return new Intl.DateTimeFormat(locale === 'ta' ? 'ta-IN' : 'en-IN', options).format(new Date(iso));
}

export function discountPercent(price, mrp) {
    if (!mrp || mrp <= price) return 0;
    return Math.round(((mrp - price) / mrp) * 100);
}

/** Stable pastel palette per category for image placeholders. */
const PALETTES = [
    ['#fbe3ec', '#b8174e'],
    ['#ece0f5', '#5a2c80'],
    ['#dfeccf', '#4a7425'],
    ['#fdf0cc', '#a86f00'],
    ['#e0eef8', '#1f5f8b'],
    ['#fde4d6', '#b4501b'],
    ['#e6f2ec', '#2f6b4f'],
    ['#f3e6db', '#7a4a26'],
];
export function paletteFor(key = '') {
    let hash = 0;
    for (const ch of String(key)) hash = (hash * 31 + ch.charCodeAt(0)) >>> 0;
    return PALETTES[hash % PALETTES.length];
}
