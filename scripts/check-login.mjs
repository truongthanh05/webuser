// Optional local end-to-end check. Credentials arrive on stdin and are never printed or saved.
import assert from 'node:assert/strict';
let input = '';
for await (const chunk of process.stdin) input += chunk;
const credentials = JSON.parse(input);
assert.equal(typeof credentials.username, 'string');
assert.equal(typeof credentials.password, 'string');
const base = 'http://127.0.0.1:8792';
const cookies = new Map();
async function request(path, options = {}) {
    const response = await fetch(base + path, {
        ...options, redirect: 'manual',
        headers: { Cookie: [...cookies].map(([key, value]) => `${key}=${value}`).join('; '), Origin: base, Referer: base + '/dang-nhap', ...options.headers },
    });
    for (const cookie of response.headers.getSetCookie()) {
        const pair = cookie.split(';', 1)[0];
        const split = pair.indexOf('=');
        cookies.set(pair.slice(0, split), pair.slice(split + 1));
    }
    return response;
}
const token = html => html.match(/name="_token"[^>]*value="([^"]+)"/)?.[1];
assert.equal((await request('/')).status, 200, 'Public forum must be readable');
assert.equal((await request('/cam-nang/chuyen-sinh')).status, 200, 'Public article must be readable');
assert.equal((await request('/tai-khoan/giftcode')).status, 302, 'Guests must log in for giftcode');
const loginPage = await request('/dang-nhap');
const loginToken = token(await loginPage.text());
assert.ok(loginToken, 'Login CSRF token missing');
const login = await request('/dang-nhap', { method: 'POST', body: new URLSearchParams({ ...credentials, _token: loginToken }) });
assert.equal(login.status, 302, 'Login should redirect');
assert.equal(new URL(login.headers.get('location'), base).pathname, '/tai-khoan/giftcode', 'Database credentials were not accepted');
const account = await request('/tai-khoan');
assert.equal(account.status, 200, 'Account page should open after login');
const accountHtml = await account.text();
assert.ok(accountHtml.includes('Giftcode') && accountHtml.includes('Donate'), 'Account actions should be visible');
assert.equal((await request('/tai-khoan/giftcode')).status, 200);
assert.equal((await request('/tai-khoan/donate')).status, 200);
const logoutToken = token(accountHtml);
assert.ok(logoutToken);
assert.equal((await request('/dang-xuat', { method: 'POST', body: new URLSearchParams({ _token: logoutToken }) })).status, 302);
assert.equal((await request('/tai-khoan/donate')).status, 302);
assert.equal((await request('/')).status, 200);
console.log(JSON.stringify({ publicReading: true, directDatabaseLogin: true, privateGiftcodeAndDonate: true, logout: true, gamePasswordChanged: false }));
