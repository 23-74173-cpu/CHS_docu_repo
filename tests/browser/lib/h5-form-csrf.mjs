// Form-only CSRF extraction for H5's authenticated HTTP checks; never logs tokens.
export function selectFormCsrf(forms, currentURL, route) {
  const current = new URL(currentURL);
  const target = new URL(route, current);
  if (target.origin !== current.origin || current.origin !== 'http://127.0.0.1:8017') throw new Error('Foreign CSRF target');
  const eligible = forms.filter(form => form.method.toLowerCase() === 'post'
    && new URL(form.action, current).origin === current.origin
    && form.tokens.length > 0);
  const matching = eligible.filter(form => new URL(form.action, current).pathname === target.pathname);
  const selected = matching.length ? matching : eligible;
  const tokens = new Set(selected.flatMap(form => form.tokens));
  if (tokens.size !== 1 || typeof [...tokens][0] !== 'string' || [...tokens][0].trim() === '') throw new Error('Missing or inconsistent same-origin form CSRF token');
  return [...tokens][0];
}

export async function authenticatedFormPost(page, route, fields) {
  const forms = await page.locator('form').evaluateAll(elements => elements.map(form => ({
    action: form.action, method: form.method,
    tokens: [...form.querySelectorAll('input[name="_token"]')].map(input => input.value),
  })));
  const csrf = selectFormCsrf(forms, page.url(), route);
  return page.request.post(new URL(route, page.url()).href, {
    form: { ...fields, _token: csrf },
    headers: { Accept: 'application/json', Referer: page.url() }, maxRedirects: 0,
  });
}
