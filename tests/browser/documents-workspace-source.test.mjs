import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('Files restores ordered, honest primary navigation without replacing committee and pinned folders', () => {
  const nav = source('resources/views/documents/_folder-nav.blade.php');
  const places = [...nav.matchAll(/data-docs-place="([a-z]+)"/g)].map(match => match[1]);
  assert.deepEqual([...new Set(places)], ['home', 'recent', 'starred', 'shared', 'trash']);
  assert.match(nav, /aria-disabled="true"[^>]*title="Recent access and modification history is not available"/);
  assert.match(nav, /aria-disabled="true"[^>]*title="Document and folder favorites are not available/);
  assert.match(nav, /'tab' => 'shared'/);
  assert.match(nav, /'archived' => 1/);
  assert.match(nav, /\$sharedRoot[^;]*collect\(\$folderRoots\)->first/);
  assert.match(nav, /data-pinned-folders/);
  assert.match(nav, /@foreach\(\$folderRoots as \$root\)/);
  assert.doesNotMatch(nav, /href="#"|javascript:/);
  const js = source('public/js/pages/document-filter.js');
  assert.match(js, /if \(!link\.closest\('\.folder-nav'\)\) \{/);
  assert.ok(js.includes("if (link.closest('.folder-nav')) return;"));
  const member = source('resources/views/member/documents.blade.php');
  assert.match(member, /\$showFolderBrowser = \$tab !== 'queue'/);
  assert.match(member, /@if\(\$showFolderBrowser\)/);
  const icons = source('resources/views/components/icon.blade.php');
  for (const name of ['house', 'history', 'star', 'network', 'trash-2']) assert.ok(icons.includes(`'${name}' =>`));
});

test('Documents has an explicit shell variant and isolates card geometry from shared portal classes', () => {
  assert.match(source('resources/views/components/app-shell.blade.php'), /layout--workspace/);
  const admin = source('resources/views/admin/documents.blade.php');
  assert.doesNotMatch(admin, /admin-redesign|admin-documents/);
  assert.match(admin, /documents-page/);
  const results = source('resources/views/documents/_results.blade.php');
  assert.doesNotMatch(results, /class="document-list |class="document-list-shell| explorer-entries/);
  assert.match(results, /class="docs-content"/);
  assert.match(results, /class="docs-grid"/);
  assert.doesNotMatch(source('resources/views/documents/_card.blade.php'), /class="document-card /);
  assert.doesNotMatch(source('resources/views/components/documents/folder-card.blade.php'), /class="folder-card /);
  const css = source('public/css/documents-workspace-v2.css');
  assert.doesNotMatch(css, /!important/);
  assert.match(css, /\.docs-content\s*\{[^}]*overflow:visible/);
  assert.match(source('public/js/ui.js'), /html\[data-uim-shell="workspace"\] \[data-document-results\]/);
  const filter = source('public/js/pages/document-filter.js');
  // B2 retains server-rendered geometry on failure instead of fabricating a
  // client empty shell (which used to choose between portal/Docs classes).
  assert.doesNotMatch(filter, /emptyResultsRegion|emptyRegion\.innerHTML/);
  assert.match(filter, /var nextRegion = parsed\.querySelector\('\[data-document-results\]'\)/);
  assert.match(filter, /if \(!nextRegion\) throw new Error\('Documents response unavailable'\)/);
});

test('Documents V2 keeps the dedicated shell and loads only its route-scoped redesign', () => {
  const layout = source('resources/views/layouts/base.blade.php');
  assert.doesNotMatch(layout, /asset\('css\/documents-workspace\.css'\)/);
  assert.match(layout, /@if\(request\(\)->routeIs\('member\.documents\*', 'member\.folders\*', 'admin\.documents\*', 'admin\.folders\*'\)\)[\s\S]*css\/documents-workspace-v2\.css/);
  assert.match(layout, /filemtime\(public_path\('css\/documents-workspace-v2\.css'\)\)/);
  assert.match(layout, /@unless\(request\(\)->routeIs\('member\.documents\*', 'member\.folders\*', 'admin\.documents\*', 'admin\.folders\*'\)\)/);
  assert.match(layout, /\.folder-workspace \.folder-card/);
  assert.doesNotMatch(source('public/css/v26.css'), /documents-workspace/);
});

test('Documents retains sidebar search and real filters with an icon-only topbar trigger', () => {
  const view = source('resources/views/documents/_folder-browser.blade.php');
  const filters = source('resources/views/documents/_filters.blade.php');
  const nav = source('resources/views/documents/_folder-nav.blade.php');
  assert.equal((nav.match(/data-open-document-search/g) || []).length, 1);
  assert.doesNotMatch(view, /data-open-document-search|data-filter-menu/);
  assert.equal((view.match(/aria-label="View options"/g) || []).length, 1);
  assert.match(view, /data-view-menu[\s\S]*@include\('documents\._filters'[\s\S]*<\/details>/);
  assert.match(filters, /data-document-filter/);
  const topbar = source('resources/views/components/topbar.blade.php');
  assert.match(topbar, /@if\(\$workspace\)\s*<button[^>]*data-document-filter-trigger[^>]*><x-icon name="sliders" \/><\/button>\s*@endif\s*@if\(\$notifications\)/);
  assert.doesNotMatch(view, /<span>Filters<\/span>/);
  const css = source('public/css/documents-workspace-v2.css');
  assert.match(css, /explorer-path-bar \{[^}]*border:1px solid var\(--docs-line\); border-radius:9px/);
  assert.match(css, /docs-file-icon>\.icon \{[^}]*stroke-width:1\.35/);
  assert.match(source('public/js/pages/document-filter.js'), /filterTrigger\.onclick = function \(\) \{ filterMenu\.open = !filterMenu\.open;/);
  for (const field of ['q', 'committee', 'type', 'uploader', 'status', 'sort', 'dir', 'view']) {
    assert.match(filters, new RegExp(`name="${field}"`), `filter form keeps ${field}`);
  }
  assert.doesNotMatch(view, /OpenCode|prototype|static documents workspace/i);
});

test('Documents V2 retains one data grid and shared folder component without replacing explorer hooks', () => {
  const results = source('resources/views/documents/_results.blade.php');
  assert.doesNotMatch(results, /document-list-section/);
  assert.match(results, /\$gridFolders = \$explorerFolders->sortBy\('name'\)/);
  assert.match(results, /data-document-grid/);
  assert.match(results, /data-explorer-items/);
  assert.match(results, /<x-documents\.folder-card/);
  const folder = source('resources/views/components/documents/folder-card.blade.php');
  assert.match(folder, /data-explorer-entry/);
  assert.match(folder, /data-folder-move-url/);
  assert.match(folder, /data-pin-url/);
  assert.match(folder, /data-drop-target/);
  assert.match(results, /@include\('documents\._card'/);
  assert.match(results, /@include\('documents\._list-row'/);
});

test('Restored workspace retains its responsive navigation and touch controls', () => {
  const layout = source('resources/views/layouts/base.blade.php');
  const browser = source('resources/views/documents/_folder-browser.blade.php');
  assert.match(layout, /min-height:44px/);
  assert.match(layout, /prefers-reduced-motion/);
  assert.match(browser, /data-open-folder-locations/);
  assert.match(browser, /data-document-view/);
  assert.match(browser, /data-open-properties/);
  assert.match(source('resources/views/documents/_card.blade.php'), /documents\.download/);
  assert.doesNotMatch(source('resources/views/components/topbar.blade.php'), /topbar-workspace-tag/);
});

test('V2 preserves the location ellipsis and every existing command independently of item menus', () => {
  const browser = source('resources/views/documents/_folder-browser.blade.php');
  assert.match(browser, /data-explorer-path-bar[\s\S]*data-actions-menu[\s\S]*name="more-vertical"[\s\S]*explorer-toolbar-actions/);
  for (const command of ['Upload document', 'Refresh', 'Copy location', 'Select all', 'Properties', 'Export CSV', 'Archived documents']) assert.ok(browser.includes(command), command);
  for (const hook of ['data-workspace-refresh', 'data-copy-location', 'data-select-all', 'data-open-properties', 'data-document-view']) assert.ok(browser.includes(hook), hook);
  const folderMenu = source('resources/views/components/documents/folder-menu.blade.php');
  assert.match(folderMenu, /@can\('grant', \$folder\)/);
  assert.match(folderMenu, /@can\('manage', \$folder\)/);
  assert.match(folderMenu, /!\$folder->isRoot\(\)/);
  assert.match(folderMenu, /@csrf @method\('DELETE'\)/);
  assert.match(folderMenu, /folders\.info/);
  assert.match(source('resources/views/documents/_list-row.blade.php'), /<x-documents\.folder-menu/);
});

test('V2 has bounded menus, responsive list/grid, focus and reduced motion without mock data', () => {
  const css = source('public/css/documents-workspace-v2.css');
  assert.match(css, /html\[data-uim-shell="workspace"\]/);
  assert.match(css, /grid-template-columns:250px minmax\(0,1fr\)/);
  assert.match(css, /grid-template-columns:repeat\(auto-fill,minmax\(min\(100%,var\(--docs-cell\)\),1fr\)\)/);
  assert.match(css, /position:fixed/);
  assert.match(css, /min-height:44px/);
  assert.match(css, /:focus-visible/);
  assert.match(css, /prefers-reduced-motion:reduce/);
  assert.match(css, /overscroll-behavior-y:auto/);
  assert.doesNotMatch(css, /overflow-wrap:anywhere|url\(https?:/);
  const js = source('public/js/pages/document-filter.js');
  assert.match(js, /Location actions/);
  assert.match(js, /\.explorer-actions-menu summary/);
  assert.match(js, /querySelectorAll\('\.document-item-menu\[open\]'\)\.forEach\(closeMenu\)/);
  assert.doesNotMatch(source('resources/views/components/documents/folder-card.blade.php'), /DEMO CFIM Budget Plan|iframe/);
});

test('Reference proportions use a centered width, wrapping grid and compact two-line cards', () => {
  const css = source('public/css/documents-workspace-v2.css');
  assert.match(css, /\.docs-content \{ width:100%; max-width:1396px; margin:0 auto/);
  assert.match(css, /--docs-cell:188px/);
  assert.doesNotMatch(css, /--docs-cell:160px|grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
  assert.match(css, /grid-auto-flow:row/);
  assert.match(css, /\.docs-card--file \{ min-height:172px/);
  assert.match(css, /\.docs-card--folder \{ min-height:118px/);
  assert.match(css, /\.docs-card-name \{[^}]*-webkit-line-clamp:2;[^}]*overflow-wrap:normal; word-break:normal; hyphens:none/);
  assert.doesNotMatch(css, /-webkit-line-clamp:3/);
  const card = source('resources/views/documents/_card.blade.php');
  assert.match(card, /\$doc->formatted_size/);
  assert.match(card, /:status="\$doc->status/);
  assert.match(card, /Shared with \{\{ \$doc->shares->count\(\)/);
});

test('Documents ellipses preserve focus/open states; only item menus have pointer hover', () => {
  const css = source('public/css/documents-workspace-v2.css');
  const trigger = ':is(.document-item-menu,.explorer-actions-menu)';
  assert.ok(css.includes(`${trigger}>summary { background:transparent;`));
  assert.ok(css.includes(`${trigger}>summary:active,`));
  assert.ok(css.includes(`${trigger}[open]>summary { background:var(--docs-soft);`));
  assert.ok(css.includes(`${trigger}>summary:focus-visible { outline:2px solid`));
  assert.match(css, /@media\(hover:hover\) and \(pointer:fine\) \{\s*html[^}]+\.document-item-menu>summary:hover \{ background:var\(--docs-soft\)/);
  assert.doesNotMatch(css, /explorer-actions-menu[^{}]*:hover/);
  assert.match(css, /explorer-path-bar \{[^}]*max-width:700px; margin:0 auto/);
  assert.match(css, /grid-template-columns:minmax\(96px,1fr\) minmax\(0,700px\) minmax\(96px,1fr\)/);
});
