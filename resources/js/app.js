const menuButton = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('#main-nav');
menuButton?.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    menuButton.setAttribute('aria-expanded', String(open));
    menuButton.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu?.classList.contains('open')) {
        menu.classList.remove('open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.focus();
    }
});

const dialog = document.querySelector('#support-dialog');
document.querySelectorAll('[data-support-open]').forEach(button => button.addEventListener('click', () => dialog.showModal()));
document.querySelectorAll('[data-dialog-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
dialog?.addEventListener('click', event => { if (event.target === dialog) { const box = dialog.getBoundingClientRect(); if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close(); } });

let toastTimeout;
function showToast(message) {
    const toast = document.querySelector('#toast');
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => { toast.hidden = true; }, 4000);
}
document.querySelectorAll('[data-unavailable]').forEach(button => button.addEventListener('click', () => showToast(`Chưa có liên kết tải ${button.dataset.unavailable}.`)));
document.querySelectorAll('[data-contact-pending]').forEach(button => button.addEventListener('click', () => {
    if (dialog?.open) dialog.querySelector('.contact-status').textContent = 'Liên kết đang được cập nhật.';
    else showToast('Liên kết đang được cập nhật.');
}));
document.querySelector('[data-copy-link]')?.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(window.location.href); showToast('Đã sao chép liên kết bài viết.'); }
    catch { showToast('Chưa sao chép được. Bạn có thể sao chép địa chỉ trên thanh trình duyệt.'); }
});

function normalize(value) { return value.toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }
document.querySelector('#faq-search')?.addEventListener('input', event => {
    const query = normalize(event.target.value.trim());
    let visible = 0;
    document.querySelectorAll('.faq-item').forEach(item => {
        item.hidden = !normalize(item.textContent).includes(query);
        if (!item.hidden) visible++;
    });
    document.querySelector('#faq-count').textContent = `${visible} câu hỏi`;
    document.querySelector('#faq-empty').hidden = visible !== 0;
});

// Keep large tables accessible without letting them widen the page.
document.querySelectorAll('.article-body table').forEach((table, index) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'table-scroll';
    wrapper.tabIndex = 0;
    wrapper.setAttribute('role', 'region');
    wrapper.setAttribute('aria-label', `Bảng thông tin ${index + 1}, cuộn ngang để xem đầy đủ`);
    table.before(wrapper);
    wrapper.append(table);
});

const motionButton = document.querySelector('[data-motion-toggle]');
function setMotion(disabled) {
    document.documentElement.classList.toggle('no-motion', disabled);
    motionButton?.setAttribute('aria-pressed', String(disabled));
    if (motionButton) motionButton.textContent = disabled ? 'Bật hiệu ứng nhấn' : 'Tắt hiệu ứng nhấn';
}
try { setMotion(localStorage.getItem('nro-reduce-motion') === 'true'); } catch { /* Storage may be restricted. */ }
motionButton?.addEventListener('click', () => {
    const disabled = !document.documentElement.classList.contains('no-motion');
    setMotion(disabled);
    try { localStorage.setItem('nro-reduce-motion', String(disabled)); } catch { /* Preference still works in this view. */ }
});

const progress = document.querySelector('#reading-progress');
if (progress) {
    const updateProgress = () => {
        const article = document.querySelector('.article-paper');
        const top = article.getBoundingClientRect().top + window.scrollY;
        const distance = Math.max(1, article.offsetHeight - window.innerHeight);
        const ratio = Math.max(0, Math.min(1, (window.scrollY - top) / distance));
        progress.style.transform = `scaleX(${ratio})`;
    };
    window.addEventListener('scroll', updateProgress, { passive: true });
    window.addEventListener('resize', updateProgress);
    updateProgress();
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            const id = entry.target.querySelector('a')?.id;
            document.querySelectorAll('.toc-panel nav a').forEach(link => link.classList.toggle('current', link.hash === `#${id}`));
        }
    }, { rootMargin: '-5% 0px -70% 0px' });
    document.querySelectorAll('.article-body h3').forEach(heading => observer.observe(heading));
}
