// Live filtering for the dog finder. Without this file the same form works with its
// "Apply filters" button and ordinary links.
//
// Every change builds the address the form would submit, fetches that page and swaps in
// the new results. The address bar is kept in step, so Back, Forward and bookmarks still work.
(() => {
    const finder = document.getElementById('finder');
    if (!finder || !window.fetch || !window.history.pushState) return;

    const DEFAULTS = { q: '', status: 'all', min: '0', sort: 'name' };
    let request = null;   // the fetch in flight, so a newer one can cancel it
    let timer = null;

    const form = () => document.getElementById('filters');
    const results = () => document.getElementById('results');

    // The address for the form's current state, leaving defaults out.
    function addressFromForm() {
        const params = new URLSearchParams();
        for (const [key, value] of new FormData(form())) {
            const text = String(value).trim();
            if (text !== '' && DEFAULTS[key] !== text) params.append(key, text);
        }
        const query = params.toString();
        return 'search.php' + (query ? '?' + query : '');
    }

    // Load an address and show it.
    // whole = false: only the results and the option counts change, so typing is not interrupted.
    // whole = true:  the filter panel is replaced too (a chip was removed, Back was pressed, ...).
    async function show(address, { whole = false, push = true, focusHeading = false } = {}) {
        if (request) request.abort();
        request = new AbortController();
        results().setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(address, { signal: request.signal, headers: { 'X-Requested-With': 'fetch' } });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = page.getElementById('finder');
            if (!fresh) throw new Error('unexpected page');

            if (whole) {
                const wasOpen = finder.querySelector('.filters-more')?.open;
                finder.replaceChildren(...fresh.children);
                const more = finder.querySelector('.filters-more');
                if (more && wasOpen !== undefined) more.open = wasOpen;
            } else {
                results().replaceWith(fresh.querySelector('#results'));
                // Refresh the numbers beside each option without touching the controls themselves.
                fresh.querySelectorAll('[data-facet]').forEach(count => {
                    const mine = finder.querySelector(`[data-facet="${count.dataset.facet}"]`);
                    if (!mine) return;
                    mine.textContent = count.textContent;
                    mine.closest('.opt').classList.toggle('opt--empty', count.closest('.opt').classList.contains('opt--empty'));
                });
                for (const selector of ['.filters-count', '.filters-actions']) {
                    const mine = finder.querySelector(selector), theirs = fresh.querySelector(selector);
                    if (mine && theirs) mine.replaceWith(theirs);
                    else if (mine) mine.remove();
                    else if (theirs && selector === '.filters-count') finder.querySelector('.filters-more summary').append(' ', theirs);
                }
            }
            document.title = page.title;
            if (push) history.pushState(null, '', address);
            if (focusHeading) document.getElementById('results-heading').focus({ preventScroll: true });
        } catch (error) {
            if (error.name !== 'AbortError') window.location.assign(address);   // fall back to a normal page load
        } finally {
            results()?.removeAttribute('aria-busy');
        }
    }

    const refresh = () => show(addressFromForm());

    // Typing: wait for a pause. Everything else: straight away.
    finder.addEventListener('input', event => {
        const target = event.target;
        if (target.id === 'min') {
            const value = Number(target.value);
            document.getElementById('min-out').textContent = value > 0 ? value + ' or higher' : 'Any score';
        }
        if (target.id === 'q' || target.id === 'min') {
            clearTimeout(timer);
            timer = setTimeout(refresh, target.id === 'q' ? 220 : 120);
        }
    });
    finder.addEventListener('change', event => {
        if (event.target.matches('input[type="checkbox"], input[type="radio"], select')) refresh();
    });
    finder.addEventListener('submit', event => {
        event.preventDefault();
        clearTimeout(timer);
        refresh();
    });

    // Chips, column headings, page links and "Clear all" are real links; load them in place.
    finder.addEventListener('click', event => {
        const link = event.target.closest('a[data-live]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
        event.preventDefault();
        const paging = link.matches('.pager a');
        show(link.getAttribute('href'), { whole: true, focusHeading: true }).then(() => {
            if (paging) results().scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        });
    });

    window.addEventListener('popstate', () => show(location.pathname.split('/').pop() + location.search, { whole: true, push: false }));

    // "/" jumps to the search box, unless you are already typing somewhere.
    document.addEventListener('keydown', event => {
        if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey) return;
        if (event.target.closest('input, select, textarea, [contenteditable]')) return;
        event.preventDefault();
        document.getElementById('q').focus();
    });

    // On small screens the filter panel starts folded away, with the search box still showing.
    if (matchMedia('(max-width: 63.99rem)').matches) {
        const more = finder.querySelector('.filters-more');
        if (more) more.open = false;
    }
})();
