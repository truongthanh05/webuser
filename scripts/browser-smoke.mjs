// Uses an already running local headless Chrome with --remote-debugging-port=9223.
// No browser/npm dependency is needed. Test target is local only.
import fs from 'node:fs/promises';
import path from 'node:path';
import assert from 'node:assert/strict';

const base = 'http://127.0.0.1:8792';
const output = path.resolve('tests/.runtime/browser');
await fs.mkdir(output, { recursive: true });
const tabs = await fetch('http://127.0.0.1:9223/json').then(r => r.json());
const tab = tabs.find(tab => tab.type === 'page');
const ws = new WebSocket(tab.webSocketDebuggerUrl);
await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
let sequence = 0;
const pending = new Map();
const events = new Map();
const errors = [];
const failedRequests = [];
ws.onmessage = ({ data }) => {
    const message = JSON.parse(data);
    if (message.id) {
        const entry = pending.get(message.id);
        pending.delete(message.id);
        if (message.error) entry?.reject(new Error(JSON.stringify(message.error)));
        else entry?.resolve(message.result);
    } else {
        if (message.method === 'Runtime.exceptionThrown') errors.push(message.params.exceptionDetails.text);
        if (message.method === 'Log.entryAdded' && message.params.entry.level === 'error') errors.push(message.params.entry.text);
        if (message.method === 'Network.loadingFailed') failedRequests.push(message.params.errorText);
        events.get(message.method)?.(message.params);
    }
};
function cdp(method, params = {}) {
    return new Promise((resolve, reject) => { const id = ++sequence; pending.set(id, { resolve, reject }); ws.send(JSON.stringify({ id, method, params })); });
}
async function evaluate(expression) {
    const result = await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (result.exceptionDetails) throw new Error(JSON.stringify(result.exceptionDetails));
    return result.result.value;
}
async function navigate(route) {
    const loaded = new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error(`Navigation timed out: ${route}`)), 15000);
        events.set('Page.loadEventFired', () => { clearTimeout(timer); events.delete('Page.loadEventFired'); resolve(); });
    });
    await cdp('Page.navigate', { url: base + route });
    await loaded;
    await evaluate('document.fonts.ready.then(() => true)');
}
async function viewport(width, height, mobile = false) {
    await cdp('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
}
async function screenshot(name, full = false) {
    const params = { format: 'png', captureBeyondViewport: full };
    if (full) { const { cssContentSize } = await cdp('Page.getLayoutMetrics'); params.clip = { x: 0, y: 0, width: cssContentSize.width, height: cssContentSize.height, scale: 1 }; }
    const { data } = await cdp('Page.captureScreenshot', params);
    await fs.writeFile(path.join(output, name), Buffer.from(data, 'base64'));
}
async function checkWidth(label) {
    const size = await evaluate('({width:innerWidth,scroll:document.documentElement.scrollWidth})');
    assert.ok(size.scroll <= size.width + 1, `${label} overflows: ${JSON.stringify(size)}`);
}
const checks = [];
try {
    await cdp('Page.enable'); await cdp('Runtime.enable'); await cdp('Network.enable'); await cdp('Log.enable');
    await viewport(1440, 1000);
    await navigate('/');
    assert.equal(await evaluate('document.querySelectorAll(".article-row").length'), 25);
    assert.equal(await evaluate('document.querySelector(".portal-banner-art").naturalWidth > 0'), true);
    await evaluate('Promise.all([...document.querySelectorAll(".game-icon-frame img")].map(i=>{i.loading="eager";return i.decode()}))');
    assert.equal(await evaluate('[...document.querySelectorAll(".game-icon-frame img")].every(i=>i.complete && i.naturalWidth>0)'), true);
    assert.equal(await evaluate('document.querySelectorAll(".platform-button").length'), 3);
    await checkWidth('desktop home');
    await screenshot('home-desktop.png', true);
    checks.push('Desktop compact forum, 25 articles, copied game icons, 3 platform download buttons and original banner');
    await evaluate('document.querySelector("[data-support-open]").click()');
    assert.equal(await evaluate('document.querySelector("dialog").open'), true);
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    await evaluate('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');
    assert.equal(await evaluate('document.querySelector("dialog").open'), false);
    checks.push('Support contact dialog opens and Escape closes it');
    await navigate('/dang-nhap');
    assert.equal(await evaluate('document.querySelectorAll("form input[type=password]").length'), 1);
    assert.equal(await evaluate('!!document.querySelector("a[href*=dang-ky]")'), false);
    await screenshot('login-desktop.png');
    await navigate('/tai-khoan');
    assert.equal(await evaluate('location.pathname'), '/dang-nhap');
    checks.push('Real login form, no registration link, guest account pages redirect to login');

    await viewport(390, 844, true);
    await navigate('/');
    await checkWidth('390px home');
    await screenshot('home-mobile.png', true);
    await evaluate('document.querySelector("[data-menu-toggle]").click()');
    assert.equal(await evaluate('document.querySelector("#main-nav").classList.contains("open")'), true);
    assert.equal(await evaluate('document.querySelector("[data-menu-toggle]").getAttribute("aria-expanded")'), 'true');
    checks.push('390px mobile home and mobile navigation');

    await navigate('/cam-nang/pha-le-hoa-ep-sao');
    await checkWidth('390px article with wide table');
    assert.ok(await evaluate('document.querySelectorAll(".table-scroll").length') >= 2);
    assert.equal(await evaluate('[...document.querySelectorAll(".toc-panel nav a")].every(a => document.getElementById(decodeURIComponent(a.hash.slice(1))))'), true);
    await evaluate('document.querySelector("[data-motion-toggle]").click()');
    assert.equal(await evaluate('document.documentElement.classList.contains("no-motion")'), true);
    await navigate('/cam-nang/chuyen-sinh');
    assert.equal(await evaluate('document.documentElement.classList.contains("no-motion")'), true);
    await evaluate('document.querySelector("[data-motion-toggle]").click()');
    await screenshot('article-mobile.png', true);
    checks.push('Article horizontal tables, valid TOC, motion preference survives navigation');

    await navigate('/hoi-dap');
    await evaluate('const field=document.querySelector("#faq-search");field.value="chan menh";field.dispatchEvent(new Event("input",{bubbles:true}))');
    assert.ok(await evaluate('[...document.querySelectorAll(".faq-item")].filter(e=>!e.hidden).length') >= 2);
    await evaluate('document.querySelector(".faq-item:not([hidden]) summary").click()');
    assert.equal(await evaluate('document.querySelector(".faq-item:not([hidden])").open'), true);
    await evaluate('document.querySelector("#faq-search").value="zzzzzzzz";document.querySelector("#faq-search").dispatchEvent(new Event("input"))');
    assert.equal(await evaluate('document.querySelector("#faq-empty").hidden'), false);
    checks.push('FAQ accent-insensitive filtering, accordion and empty state');

    for (const width of [360, 768, 1024]) {
        await viewport(width, 900, width < 700);
        for (const route of ['/', '/cam-nang', '/tai-game', '/dang-nhap', '/ho-tro', '/cam-nang/pha-le-hoa-ep-sao']) {
            await navigate(route); await checkWidth(`${width}px ${route}`);
        }
    }
    checks.push('No page overflow at 360px, 768px and 1024px for home, list, downloads and article');
    await viewport(1440, 1000);
    await navigate('/cam-nang/chuyen-sinh');
    await screenshot('article-desktop.png', true);
    await cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    await navigate('/');
    assert.equal(await evaluate('getComputedStyle(document.querySelector(".attention")).animationName'), 'none');
    checks.push('Reduced-motion device preference disables animated badges');
    assert.deepEqual(errors, [], 'Browser console must have no errors');
    assert.deepEqual(failedRequests, [], 'All browser requests must complete');
    const report = { checks, errors, failedRequests, screenshots: output, testedAt: new Date().toISOString() };
    await fs.writeFile(path.join(output, 'browser-report.json'), JSON.stringify(report, null, 2));
    console.log(JSON.stringify(report, null, 2));
} finally { ws.close(); }
