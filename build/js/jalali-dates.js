// هیچ تاریخ میلادی نمایش داده نمی‌شود: متن‌های YYYY-MM-DD صفحه به شمسی تبدیل می‌شوند.
// فقط متن نمایشی تغییر می‌کند؛ ورودی‌ها و مقادیر data-* دست‌نخورده می‌مانند.
(() => {
    const pattern = /\b((?:19|20)\d{2})-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])(?:[ T]([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d(?:\.\d+)?)?)?(?![\d-])/g;
    const formatter = new Intl.DateTimeFormat('en-US-u-ca-persian', { year: 'numeric', month: '2-digit', day: '2-digit' });
    const skip = 'script, style, textarea, input, code, pre, [contenteditable], .keep-gregorian';

    function toJalali(match, year, month, day, hour, minute) {
        const parts = Object.fromEntries(
            formatter.formatToParts(new Date(Number(year), Number(month) - 1, Number(day), 12))
                .map(part => [part.type, part.value])
        );
        const date = `${parts.year}/${parts.month}/${parts.day}`;
        return hour ? `${date} ${hour}:${minute}` : date;
    }

    function convert(node) {
        if (node.nodeType === Node.TEXT_NODE) {
            if (node.parentElement?.closest(skip)) return;
            const text = node.nodeValue.replace(pattern, toJalali);
            if (text !== node.nodeValue) node.nodeValue = text;
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE) return;
        const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        nodes.forEach(convert);
    }

    convert(document.body);
    new MutationObserver(records => records.forEach(record => {
        if (record.type === 'characterData') convert(record.target);
        else record.addedNodes.forEach(convert);
    })).observe(document.body, { childList: true, subtree: true, characterData: true });
})();
