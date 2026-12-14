// Allow-list HTML sanitizer for admin-authored question text/options rendered with v-html.
// Keeps simple formatting (and the `class` attribute for Tailwind styling); drops scripts,
// event handlers, iframes, styles, javascript: links and everything else.

const ALLOWED_TAGS = new Set([
    'B', 'STRONG', 'I', 'EM', 'U', 'S', 'SMALL', 'MARK', 'SUB', 'SUP', 'BR', 'HR',
    'P', 'DIV', 'SPAN', 'UL', 'OL', 'LI', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6',
    'BLOCKQUOTE', 'CODE', 'PRE', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD', 'A', 'IMG',
]);

const DROP_WITH_CONTENT = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE', 'NOSCRIPT', 'SVG', 'MATH', 'FORM', 'INPUT', 'TEXTAREA', 'SELECT', 'BUTTON', 'LINK', 'META', 'BASE']);

const isSafeUrl = (value, { allowDataImage = false } = {}) => {
    const v = String(value || '').trim().toLowerCase();
    if (v.startsWith('https://') || v.startsWith('http://') || v.startsWith('/')) return !v.startsWith('//');
    return allowDataImage && /^data:image\/(png|jpe?g|gif|webp);base64,/.test(v);
};

const cleanNode = (node) => {
    [...node.childNodes].forEach((child) => {
        if (child.nodeType === Node.TEXT_NODE) return;
        if (child.nodeType !== Node.ELEMENT_NODE) {
            child.remove();
            return;
        }
        if (DROP_WITH_CONTENT.has(child.tagName)) {
            child.remove();
            return;
        }
        if (!ALLOWED_TAGS.has(child.tagName)) {
            cleanNode(child);
            child.replaceWith(...child.childNodes); // unwrap, keep text
            return;
        }

        [...child.attributes].forEach((attr) => {
            const name = attr.name.toLowerCase();
            const keep =
                name === 'class' ||
                (child.tagName === 'A' && name === 'href' && isSafeUrl(attr.value)) ||
                (child.tagName === 'IMG' && name === 'src' && isSafeUrl(attr.value, { allowDataImage: true })) ||
                (child.tagName === 'IMG' && name === 'alt') ||
                ((child.tagName === 'TD' || child.tagName === 'TH') && (name === 'colspan' || name === 'rowspan'));
            if (!keep) child.removeAttribute(attr.name);
        });

        if (child.tagName === 'A') {
            child.setAttribute('target', '_blank');
            child.setAttribute('rel', 'noopener noreferrer nofollow');
        }

        cleanNode(child);
    });
};

export function safeHtml(html) {
    if (html === null || html === undefined) return '';
    const doc = new DOMParser().parseFromString(`<div>${String(html)}</div>`, 'text/html');
    const root = doc.body.firstElementChild;
    if (!root) return '';
    cleanNode(root);
    return root.innerHTML;
}

export default safeHtml;
