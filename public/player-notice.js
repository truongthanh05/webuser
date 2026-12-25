document.querySelectorAll('.player-notice').forEach(bar => {
    const text = bar.querySelector('.notice-text');
    const copy = text.cloneNode(true);
    copy.setAttribute('aria-hidden', 'true');
    text.after(copy);
    bar.classList.add('is-running');
});
