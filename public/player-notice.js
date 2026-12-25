document.querySelectorAll('.player-notice').forEach(bar => {
    const text = bar.querySelector('.notice-text');
    const toggle = bar.querySelector('.notice-toggle');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const copy = text.cloneNode(true);
    copy.setAttribute('aria-hidden', 'true');
    text.after(copy);

    function size() {
        // Keep reading speed stable across devices, zoom levels and font changes.
        const speed = window.matchMedia('(max-width: 600px)').matches ? 48 : 62;
        bar.style.setProperty('--notice-time', text.getBoundingClientRect().width / speed + 's');
    }
    function update() {
        const enabled = !reduced.matches && !document.documentElement.classList.contains('no-motion');
        toggle.hidden = !enabled;
        bar.classList.toggle('is-running', enabled && !bar.classList.contains('is-paused'));
        if (enabled) size();
    }
    toggle.addEventListener('click', () => {
        const paused = bar.classList.toggle('is-paused');
        toggle.setAttribute('aria-label', paused ? 'Tiếp tục chạy thông báo' : 'Tạm dừng để đọc thông báo');
        toggle.querySelector('path').setAttribute('d', paused ? 'M5 3l12 7-12 7z' : 'M5 3h3v14H5zm7 0h3v14h-3z');
        update();
    });
    new ResizeObserver(size).observe(text);
    new MutationObserver(update).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    reduced.addEventListener('change', update);
    update();
});
