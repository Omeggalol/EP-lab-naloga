const guide = document.querySelector('#open-guide');
if (guide) {
    guide.hidden = false;
    guide.addEventListener('click', () => document.querySelector('#roasts').showModal());
}

const results = document.querySelector('#results');
if (results) {
    const form = document.querySelector('#filters');
    let timer;
    let pending;

    async function refresh() {
        clearTimeout(timer);
        pending?.abort();
        const request = new AbortController();
        pending = request;

        const url = new URL(form.action);
        const params = new URLSearchParams(new FormData(form));
        if (!params.get('q')) params.delete('q');
        if (!params.get('roast')) params.delete('roast');
        if (params.get('sort') === 'default') params.delete('sort');
        url.search = params;
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {signal: request.signal});
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            results.replaceChildren(...page.querySelector('#results').childNodes);
            history.replaceState(null, '', url);
        } catch (error) {
            if (!request.signal.aborted) location.assign(url);
        } finally {
            if (request === pending) results.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
    form.elements.q.addEventListener('input', () => {
        clearTimeout(timer);
        pending?.abort();
        timer = setTimeout(refresh, 300);
    });
    document.querySelector('.toolbar').addEventListener('change', refresh);
}
