const consentKey = 'qevanto-cookie-choice';
const banner = document.querySelector('#consent-banner');

if (banner && !localStorage.getItem(consentKey)) {
    banner.classList.add('show');
}

document.querySelectorAll('[data-consent]').forEach((button) => {
    button.addEventListener('click', () => {
        localStorage.setItem(consentKey, button.dataset.consent);
        banner?.classList.remove('show');
    });
});

document.querySelector('[data-cookie-settings]')?.addEventListener('click', (event) => {
    event.preventDefault();
    localStorage.removeItem(consentKey);
    banner?.classList.add('show');
});

document.querySelector('#chat-launch')?.addEventListener('click', () => {
    document.querySelector('#chat-panel')?.classList.toggle('open');
});
