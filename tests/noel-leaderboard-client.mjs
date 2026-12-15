import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

let now = 1900000000000;
let sequence = 0;
const timers = new Map();
const listeners = {};
const error = {textContent: '', hidden: true};
const board = {
    dataset: {url: '/su-kien/noel/bang-xep-hang', refreshAfter: '15'},
    innerHTML: 'Initial standings', attributes: {},
    setAttribute(name, value) { this.attributes[name] = value; },
    querySelector() { return error; },
};
const document = {hidden: false, querySelector: () => board, addEventListener(name, callback) { listeners[name] = callback; }};
let requests = 0;
let fail = false;
let release;
let wait = false;
const context = {
    document, AbortController, Date: {now: () => now},
    setTimeout(callback, delay) { const id = ++sequence; timers.set(id, {callback, at: now + delay}); return id; },
    clearTimeout(id) { timers.delete(id); },
    async fetch(url, options) {
        requests++;
        assert.equal(url, board.dataset.url);
        assert.equal(options.cache, 'no-store');
        if (wait) await new Promise(resolve => { release = resolve; });
        if (fail) throw new Error('Network unavailable');
        return {ok: true, json: async () => ({html: 'Updated standings ' + requests, refresh_after: 15})};
    },
};
vm.runInNewContext(fs.readFileSync(new URL('../public/noel-leaderboard.js', import.meta.url), 'utf8'), context);
const next = () => [...timers.values()].sort((a, b) => a.at - b.at)[0];
assert.equal(next().at - now, 15000, 'initial delay is fifteen seconds even if the device clock differs from the server');
assert.equal(requests, 0);
let entry = [...timers.entries()][0]; timers.delete(entry[0]); now = entry[1].at;
await entry[1].callback();
assert.equal(requests, 1);
assert.equal(board.innerHTML, 'Updated standings 1');
assert.equal(next().at - now, 15000);
assert.equal(board.attributes['aria-busy'], 'false');
document.hidden = true; listeners.visibilitychange();
assert.equal(timers.size, 0, 'hidden tabs do not keep polling');
now += 15001; document.hidden = false; wait = true;
const pending = listeners.visibilitychange();
listeners.visibilitychange();
assert.equal(requests, 2, 'resuming a tab does not create overlapping requests');
release(); await new Promise(resolve => setImmediate(resolve));
assert.equal(board.innerHTML, 'Updated standings 2');
assert.equal(next().at - now, 15000);
wait = false; fail = true;
entry = [...timers.entries()][0]; timers.delete(entry[0]); now = entry[1].at;
await entry[1].callback();
assert.equal(board.innerHTML, 'Updated standings 2', 'network errors preserve the last visible table');
assert.equal(error.hidden, false);
assert.equal(next().at - now, 15000, 'network failures retry after fifteen seconds');
console.log('Noel polling: timing, visibility, overlap protection and failure recovery PASS');
