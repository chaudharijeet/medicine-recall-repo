// Read a single printed label or cropped invoice line. No fuzzy batch matching.
function words(value) {
    return ' ' + value.normalize('NFKC').toLowerCase()
        .replace(/(\d)\s*(mg|mcg|ml|g)\b/g, '$1 $2')
        .replace(/[^\p{L}\p{N}.%]+/gu, ' ').trim() + ' ';
}

export function readLabel(text, products) {
    const prefix = /\b(?:(?:batch|lot)(?:[ \t]*(?:number|no)\.?)?|b\.?[ \t]*no\.?)(?=[ \t:#\r\n-]|$)[ \t:#-]*/gi;
    const labels = Array.from(text.matchAll(prefix));
    const printed = words(text);
    const seen = value => words(value).trim() && printed.includes(words(value));
    const named = products.filter(p => seen(p.name));
    const candidates = named.filter(p => seen(p.maker));
    // A strip can repeat its code, but never pair a first-line name with a second-line batch.
    if (labels.length > 1 || new Set(named.map(p => words(p.name))).size > 1) {
        return {problem: 'Several labels detected. Crop the photo to one medicine and one printed batch.'};
    }
    const start = labels[0];
    const raw = start && text.slice(start.index + start[0].length);
    const batch = raw?.match(/^([A-Za-z0-9][A-Za-z0-9._/-]{0,31})(?=\s|$)/)?.[1] || '';
    // Leave the choice open when the maker or dosage form cannot distinguish the options.
    const product = candidates.length === 1 ? candidates[0].value : '';
    if (!batch && !product) {
        return {problem: 'No clear label found. Try a tighter crop or enter the details manually.'};
    }
    return {batch, product};
}
