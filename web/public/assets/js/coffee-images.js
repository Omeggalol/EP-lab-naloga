for (const row of document.querySelectorAll('.coffee-image')) {
    const button = row.querySelector('button');
    const removal = row.querySelector('input[type="hidden"]');
    const replacement = row.querySelector('input[type="file"]');

    button.addEventListener('click', () => {
        const removing = row.classList.toggle('is-removed');
        removal.disabled = !removing;
        replacement.disabled = removing;
        row.querySelector('label').hidden = removing;
        row.querySelector('.removal-status').hidden = !removing;
        button.querySelector('span').textContent = removing ? 'Prekliči izbris' : 'Izbriši sliko';
    });
}
