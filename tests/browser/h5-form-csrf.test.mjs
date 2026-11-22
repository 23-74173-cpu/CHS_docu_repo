// Node-only regression: form selection and outgoing request contract, not live logout.
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import test from 'node:test';

const helper = new URL('./lib/h5-form-csrf.mjs', import.meta.url);
const base = 'http://127.0.0.1:8017';
async function api() {
  assert.ok(existsSync(helper), 'Form-CSRF helper is not implemented');
  return import(helper.href);
}

test('logout uses its actual form token without a meta element or token override', async () => {
  const { authenticatedFormPost } = await api();
  const calls = [];
  const page = {
    url: () => base + '/member/dashboard',
    locator: selector => {
      assert.equal(selector, 'form', 'must inspect real forms, not a nonexistent meta tag');
      return { evaluateAll: async () => [
        { action: base + '/member/requests', method: 'post', tokens: ['other-form-token'] },
        { action: base + '/member/logout', method: 'post', tokens: ['logout-form-token'] },
      ] };
    },
    request: { post: async (url, options) => { calls.push({ url, options }); return { status: () => 302 }; } },
  };
  const response = await authenticatedFormPost(page, '/member/logout', { _token: 'must-not-override' });
  assert.equal(response.status(), 302);
  assert.equal(calls.length, 1);
  assert.equal(calls[0].url, base + '/member/logout');
  assert.deepEqual(calls[0].options.form, { _token: 'logout-form-token' });
  assert.equal(calls[0].options.maxRedirects, 0);
  assert.equal(calls[0].options.headers.Referer, page.url());
});

test('other authenticated writes can use a consistent same-origin form token', async () => {
  const { selectFormCsrf } = await api();
  assert.equal(selectFormCsrf([
    { action: '/member/logout', method: 'post', tokens: ['session-token'] },
    { action: '/member/requests', method: 'post', tokens: ['session-token'] },
  ], base + '/member/dashboard', '/member/requests/123/acknowledge'), 'session-token');
});

test('missing or inconsistent form tokens refuse before dispatch without exposing values', async () => {
  const { selectFormCsrf, authenticatedFormPost } = await api();
  assert.throws(() => selectFormCsrf([], base, '/member/logout'), /^Error: Missing or inconsistent same-origin form CSRF token$/);
  assert.throws(() => selectFormCsrf([
    { action: '/one', method: 'post', tokens: ['private-one'] },
    { action: '/two', method: 'post', tokens: ['private-two'] },
  ], base, '/member/logout'), /^Error: Missing or inconsistent same-origin form CSRF token$/);
  let dispatched = false;
  const page = { url: () => base, locator: () => ({ evaluateAll: async () => [] }), request: { post: async () => { dispatched = true; } } };
  await assert.rejects(authenticatedFormPost(page, '/member/logout', {}), /Missing or inconsistent/);
  assert.equal(dispatched, false);
});

test('foreign targets and foreign/GET forms cannot supply CSRF', async () => {
  const { selectFormCsrf } = await api();
  assert.throws(() => selectFormCsrf([], base, 'https://example.invalid/logout'), /Foreign CSRF target/);
  assert.throws(() => selectFormCsrf([
    { action: 'https://example.invalid/logout', method: 'post', tokens: ['foreign-token'] },
    { action: '/member/logout', method: 'get', tokens: ['get-token'] },
  ], base, '/member/logout'), /Missing or inconsistent/);
});
