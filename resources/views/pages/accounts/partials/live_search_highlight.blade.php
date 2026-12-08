{{--
    Live search highlight for an accounts list page.
    As the user types in the search box, rows on the current page whose text
    matches are highlighted (row turns yellow, matching words are marked).
    Rows are not hidden; the form's Search button still searches all records.

    @include('pages.accounts.partials.live_search_highlight', [
        'input' => 'input[name=search]',            // search box selector
        'rows'  => 'table.x tbody tr, .account-mobile-card', // rows / cards
    ])
--}}
@once
@push('styles')
<style>
    .ls-match > td { background-color: #FEF9C3 !important; }
    .ls-match > td:first-child { box-shadow: inset 4px 0 0 #EAB308; }
    .account-mobile-card.ls-match { background-color: #FEF9C3 !important; outline: 2px solid #EAB308; }
    mark.ls-hl { background: #FACC15; color: #111; padding: 0 1px; border-radius: 3px; }
    body[data-theme-version="dark"] .ls-match > td,
    body[data-theme-version="dark"] .account-mobile-card.ls-match { background-color: rgba(234, 179, 8, 0.18) !important; }
</style>
@endpush
@push('scripts')
<script>
window.gtmsLiveSearch = function (inputSelector, rowSelector) {
    const input = document.querySelector(inputSelector);
    if (!input) return;
    input.setAttribute('autocomplete', 'off');
    const rows = Array.from(document.querySelectorAll(rowSelector))
        .filter(r => !(r.tagName === 'TR' && r.children.length === 1)); // skip "no records" rows

    const SKIP = /^(SCRIPT|STYLE|BUTTON|SELECT|OPTION|TEXTAREA|INPUT|FORM|svg)$/i;
    const esc = t => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    function unmark(row) {
        row.querySelectorAll('mark.ls-hl').forEach(m => {
            const p = m.parentNode;
            p.replaceChild(document.createTextNode(m.textContent), m);
            p.normalize();
        });
    }

    function textNodes(row) {
        const out = [];
        const walker = document.createTreeWalker(row, NodeFilter.SHOW_TEXT, {
            acceptNode(n) {
                for (let el = n.parentElement; el && el !== row; el = el.parentElement) {
                    if (SKIP.test(el.tagName) || el.classList.contains('btn')) return NodeFilter.FILTER_REJECT;
                }
                return n.nodeValue.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
            }
        });
        while (walker.nextNode()) out.push(walker.currentNode);
        return out;
    }

    function mark(nodes, re) {
        nodes.forEach(n => {
            re.lastIndex = 0;
            if (!re.test(n.nodeValue)) return;
            const frag = document.createDocumentFragment();
            let last = 0;
            n.nodeValue.replace(re, (m, off) => {
                frag.append(n.nodeValue.slice(last, off));
                const el = document.createElement('mark');
                el.className = 'ls-hl';
                el.textContent = m;
                frag.append(el);
                last = off + m.length;
                return m;
            });
            frag.append(n.nodeValue.slice(last));
            n.replaceWith(frag);
        });
    }

    function run() {
        const q = input.value.trim();
        let first = null;
        rows.forEach(r => {
            unmark(r);
            r.classList.remove('ls-match');
            if (q.length < 2) return;
            const re = new RegExp(esc(q), 'gi');
            const nodes = textNodes(r);
            if (!re.test(nodes.map(n => n.nodeValue).join(' '))) return;
            r.classList.add('ls-match');
            mark(nodes, re);
            if (r.offsetParent !== null) first = first || r;
        });
        if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    let t;
    input.addEventListener('input', () => { clearTimeout(t); t = setTimeout(run, 200); });
    if (input.value.trim()) run();
};
</script>
@endpush
@endonce
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.gtmsLiveSearch(@json($input), @json($rows));
});
</script>
@endpush
