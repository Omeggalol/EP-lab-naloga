// Spremembe prijave sporočimo drugim zavihkom brez pošiljanja osebnih podatkov.
const sessionScript = document.currentScript;
if ('BroadcastChannel' in window) {
    const channel = new BroadcastChannel('zrno-session-' + sessionScript.dataset.home);
    channel.onmessage = () => location.replace(sessionScript.dataset.home);
    if (sessionScript.hasAttribute('data-changed')) channel.postMessage('changed');
}

// Ob vrnitvi iz predpomnilnika preverimo trenutno sejo z GET, brez ponovne oddaje obrazca.
window.addEventListener('pageshow', event => {
    if (event.persisted) location.replace(location.href);
});
