// Group PDF fragments by baseline. Keep amounts from other rows out of the match.
export function lines(items) {
    const rows = [];
    for (const item of items.filter(i => i.str?.trim()).sort((a,b) => b.transform[5]-a.transform[5])) {
        const y = item.transform[5];
        if (!rows.length || rows.at(-1).y - y > 2) rows.push({y, parts: []});
        rows.at(-1).parts.push(item);
    }
    return rows.map(({parts}) => parts.sort((a,b) => a.transform[4]-b.transform[4]).map(i => i.str).join(' '));
}

// Only explicit totals count. A rate, tax base or missing field is never a zero.
export function withholding(rows) {
    const values = new Set();
    let exempt = false;
    for (let row of rows) {
        row = row.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/\s+/g,' ').trim();
        if (/\banulad[oa]\b/.test(row)) return null;
        if (/\b(sem retencao|dispensa de retencao|nao sujeito a retencao)\b/.test(row)) exempt = true;
        const match = row.match(/^(?:(?:total|valor) (?:de |da )?)?(?:retencao(?: na fonte)?(?: (?:de |em )?irs)?|irs(?: retido)?(?: na fonte)?)\s*[:=–-]?\s*(?:€\s*)?(\d{1,3}(?:[. ]\d{3})+|\d+),(\d{2})\s*(?:€|eur)?$/);
        if (match) values.add(Number(match[1].replace(/[. ]/g,'') + match[2]));
    }
    if (values.size !== 1) return null;
    const [cents] = values;
    return Number.isSafeInteger(cents) && !(exempt && cents) ? cents : null;
}
