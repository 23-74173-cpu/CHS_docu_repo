// Offline source guard: a Blade conditional and a component slot on the same line
// (`@if(...)<x-slot:action>...</x-slot:action>@endif`) compiles but produces PHP that
// fails to parse ("unexpected end of file"), a 500 on render. Keep them on separate lines.
// Regression: committee-requests/_results.blade.php, 11 November 2026.
import assert from 'node:assert/strict';
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { test } from 'node:test';

const root = new URL('../../resources/views/', import.meta.url).pathname;
const views = dir => readdirSync(dir).flatMap(name => {
  const path = join(dir, name);
  return statSync(path).isDirectory() ? views(path) : name.endsWith('.blade.php') ? [path] : [];
});

test('no Blade conditional shares a line with a component slot tag', () => {
  const offenders = [];
  for (const file of views(root)) {
    readFileSync(file, 'utf8').split('\n').forEach((line, index) => {
      if (/@(if|elseif|else|can|cannot|isset|unless|auth|guest)\b[^\n]*<\/?x-slot\b/.test(line) || /<\/x-slot(:[\w-]+)?>\s*@end\w*/.test(line)) {
        offenders.push(`${file.slice(root.length)}:${index + 1}`);
      }
    });
  }
  assert.deepEqual(offenders, [], `put the directive and the slot on separate lines: ${offenders.join(', ')}`);
});
