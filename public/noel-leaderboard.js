(() => {
    'use strict';
    const board = document.querySelector('[data-noel-leaderboard]');
    if (!board) return;
    const interval = 600000;
    let deadline = Date.now() + Number(board.dataset.refreshAfter) * 1000;
    let timer;
    let busy = false;

    function schedule() {
        clearTimeout(timer);
        if (!document.hidden) timer = setTimeout(refresh, Math.max(1000, deadline - Date.now()));
    }

    async function refresh() {
        if (busy || document.hidden) return;
        if (Date.now() < deadline) { schedule(); return; }
        busy = true;
        board.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(board.dataset.url, {
                headers: {'Accept': 'application/json'}, credentials: 'same-origin',
                cache: 'no-store', signal: controller.signal,
            });
            if (!response.ok) throw new Error('Ranking unavailable');
            const data = await response.json();
            if (typeof data.html !== 'string' || !Number.isFinite(data.refresh_after)) throw new Error('Invalid snapshot');
            // HTML is rendered by the same-origin Blade partial, which escapes player names.
            board.innerHTML = data.html;
            deadline = Date.now() + Math.max(1, data.refresh_after) * 1000;
        } catch {
            const message = board.querySelector('[data-noel-refresh-error]');
            if (message) {
                message.textContent = 'Chưa tải được bảng mới. Giữ kết quả hiện tại và tự thử lại sau 10 phút.';
                message.hidden = false;
            }
            deadline = Date.now() + interval;
        } finally {
            clearTimeout(timeout);
            busy = false;
            board.setAttribute('aria-busy', 'false');
            schedule();
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else refresh();
    });
    schedule();
})();
