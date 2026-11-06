// Zero-network synthetic DOM: exercise the actual upload runtime with a fake XHR.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { test } from 'node:test';

const source = readFileSync(new URL('../../public/js/pages/upload.js', import.meta.url), 'utf8');

function fixture() {
  const listeners = () => ({
    handlers: {},
    addEventListener(name, fn) { (this.handlers[name] ??= []).push(fn); },
    emit(name, event = {}) { for (const fn of this.handlers[name] ?? []) fn(event); },
  });
  const element = () => ({ ...listeners(), dataset: {}, style: {}, hidden: false,
    classList: { add() {}, remove() {} }, setAttribute() {}, removeAttribute() {} });
  const nodes = Object.fromEntries(['up-file', 'dropzoneText', 'fileHint', 'uploadSubmit', 'uploadTrack', 'uploadFill'].map(id => [id, element()]));
  nodes['up-file'].files = [{ name: 'synthetic.txt', size: 12 }];
  let replays = 0;
  const form = { ...element(), action: '/synthetic-upload', requestSubmit() { replays++; }, submit() { replays++; } };
  const document = { getElementById: id => nodes[id], querySelectorAll: () => [zone] };
  const zone = { ...element(), ownerDocument: document, querySelector: selector => nodes[selector.slice(1)], closest: () => form, getAttribute: () => '100' };
  const requests = [];
  class XHR {
    constructor() { Object.assign(this, listeners()); this.upload = listeners(); requests.push(this); }
    open() {} setRequestHeader() {} send() {}
  }
  const window = { XMLHttpRequest: XHR, FormData: class {}, location: { href: '/synthetic' } };
  runInNewContext(source, { window, document, XMLHttpRequest: XHR, FormData: window.FormData });
  return { form, nodes, requests, replays: () => replays };
}

for (const outcome of ['error', 'timeout', 'abort', 'http-500', 'http-419']) {
  test(`uncertain upload ${outcome} never replays automatically`, () => {
    const f = fixture();
    f.form.emit('submit', { defaultPrevented: false, preventDefault() {} });
    assert.equal(f.requests.length, 1);
    const xhr = f.requests[0];
    if (outcome.startsWith('http-')) { xhr.status = Number(outcome.slice(5)); xhr.emit('load'); }
    else xhr.emit(outcome);
    assert.equal(f.replays(), 0);
    assert.match(f.nodes.fileHint.textContent, /check/i);
  });
}

test('transfer completion reports waiting for the server and blocks a second dispatch', () => {
  const f = fixture();
  const event = { defaultPrevented: false, preventDefault() {} };
  f.form.emit('submit', event);
  f.requests[0].upload.emit('progress', { lengthComputable: true, loaded: 10, total: 10 });
  assert.match(f.nodes.fileHint.textContent, /100%/);
  f.requests[0].upload.emit('load');
  assert.match(f.nodes.fileHint.textContent, /waiting for the server/i);
  f.form.emit('submit', event);
  assert.equal(f.requests.length, 1);
});

test('422 without proof of no write remains guarded without resending', () => {
  const f = fixture();
  f.form.emit('submit', { defaultPrevented: false, preventDefault() {} });
  const xhr = f.requests[0];
  xhr.status = 422;
  xhr.responseText = JSON.stringify({ errors: { file: ['Invalid file.'] } });
  xhr.emit('load');
  assert.match(f.nodes.fileHint.textContent, /result is unknown/i);
  assert.equal(f.nodes.uploadSubmit.disabled, true);
  f.form.emit('submit', { defaultPrevented: false, preventDefault() {} });
  assert.equal(f.requests.length, 1);
  assert.equal(f.replays(), 0);
});
