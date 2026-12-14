// Brez te nadgradnje obrazec pošlje isti GET ob kliku na »Išči«.
const form = document.querySelector('#filters');
const results = document.querySelector('#results');
let timer;
let request;

async function refresh() {
    const url = new URL(form.action);
    url.search = new URLSearchParams(new FormData(form));
    request = new AbortController();
    try {
        const response = await fetch(url, {signal: request.signal});
        if (!response.ok) throw new Error();
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        results.replaceChildren(...page.querySelector('#results').childNodes);
        // Ob spremembi seje osvežimo tudi skriti žeton za odjavo.
        const nav = document.querySelector('header nav');
        const updatedNav = page.querySelector('header nav');
        if (!nav.isEqualNode(updatedNav)) nav.replaceWith(updatedNav);
        history.replaceState(null, '', url);
    } catch (error) {
        if (error.name !== 'AbortError') location.assign(url);
    }
}

form.addEventListener('input', () => {
    clearTimeout(timer);
    request?.abort();
    timer = setTimeout(refresh, 300);
});
