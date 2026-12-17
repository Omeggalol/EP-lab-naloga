// Tudi brez JavaScripta gumb uporabi isti obrazec. S fetch ohranimo že vpisani gesli.
const registration = document.querySelector('.registration');
const refreshCaptcha = registration.elements.refresh_captcha;

refreshCaptcha.addEventListener('click', async (event) => {
    event.preventDefault();
    refreshCaptcha.disabled = true;
    const body = new URLSearchParams({
        csrf_token: registration.elements.csrf_token.value,
        captcha_id: registration.elements.captcha_id.value,
        refresh_captcha: '1'
    });
    try {
        const response = await fetch(registration.action, {method: 'POST', body});
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = page.querySelector('#captcha');
        if (!next) throw new Error();
        registration.elements.csrf_token.value = page.querySelector('[name="csrf_token"]').value;
        registration.querySelector('#captcha').replaceWith(next);
        next.querySelector('input[name="captcha"]').focus();
    } catch {
        registration.querySelector('#captcha small').textContent = 'Slike ni mogoče naložiti. Poskusi znova.';
    } finally {
        refreshCaptcha.disabled = false;
    }
});
