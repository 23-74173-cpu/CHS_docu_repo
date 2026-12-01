import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('portal headers omit breadcrumbs and decorative icons but retain help and Documents exclusion', () => {
    const view = source('resources/views/components/page-header.blade.php');
    assert.match(view, /page-head-editorial/);
    const portal = view.split('@if($v26Header)')[1].split('@else')[0];
    assert.doesNotMatch(portal, /editorial-crumbs|editorial-header-icon|Breadcrumb/);
    assert.doesNotMatch(portal, /<x-ui\.info-popover/);
    assert.match(portal, /class="page-header-help"/);
    const card = source('resources/views/components/ui/card.blade.php');
    assert.doesNotMatch(card, /<x-ui\.info-popover/);
    assert.match(card, /class="card-header-help"/);
    assert.match(portal, /class="page-title"/);
    assert.match(portal, /class="page-subtitle"/);
    assert.match(view, /member\.documents\*.*member\.folders\*.*admin\.documents\*.*admin\.folders\*/);
    assert.doesNotMatch(view, /data-filter-toggle|<x-ui\.filter-card|<x-quick-actions/);
});

test('roster and member directories share structured identity/footer and responsive presentation', () => {
    const roster = source('resources/views/guest-requests/roster.blade.php');
    const members = source('resources/views/admin/members.blade.php');
    for (const view of [roster, members]) {
        assert.doesNotMatch(view, /person-card-header/);
        assert.match(view, /person-card-identity/);
        assert.match(view, /person-card-footer/);
        assert.match(view, /<x-avatar/);
    }
    assert.doesNotMatch(roster, /data-list-view|list-view-toggle/);
    assert.match(members, /data-list-view-key="admin-members"/);
    assert.match(members, /<x-ui\.list-view-toggle[^>]*controls="admin-members"/);
    assert.match(members, /part="committees"/);
    assert.match(members, /part="roles"/);
    const css = source('public/css/selected-reworks.css');
    assert.match(css, /:is\(\.member-directory,\.roster-directory\)\{grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
    assert.match(css, /@media\(max-width:720px\)/);
    assert.match(css, /\.person-card-footer\{[^}]*margin-top:auto/);
    assert.match(css, /\[data-dashboard-workload\]>.card-header\[data-card-help\]>\.ui-toolbar\{[^}]*justify-self:end/);
});

test('Institutional login preserves auth and gates test-user buttons to local/testing', () => {
    const view = source('resources/views/auth/login.blade.php');
    assert.match(view, /institutional-login/);
    assert.match(view, /institutional-visual/);
    assert.match(view, /<x-brand-logo/);
    assert.match(view, /method="POST" action="{{ \$action \?\? route\('login\.store'\) }}/);
    assert.match(view, /@csrf/);
    assert.match(view, /old\('email'\)/);
    assert.match(view, /\$errors->all\(\)/);
    assert.match(view, /route\('google\.redirect'\)/);
    assert.match(view, /autocomplete="current-password"/);
    assert.match(view, /aria-pressed="false"/);
    assert.match(view, /@if\(in_array\(app\(\)->environment\(\), \['local', 'testing'\], true\) && config\('demo\.shortcuts'\) === true\)/);
    assert.match(view, /route\('demo\.login'\)/);
    assert.match(view, /config\('demo\.shortcut_accounts', \[\]\)/);
});

test('login autofill stays white and modal backdrops are neutral', () => {
    const css = source('public/css/selected-reworks.css');
    assert.match(css, /:autofill.*:-webkit-autofill/);
    assert.match(css, /box-shadow:0 0 0 1000px #fff inset!important/);
    assert.match(source('public/css/ui.css'), /body \.uim-modal-backdrop\{background:#181818a6\}/);
    assert.doesNotMatch(css, /background:#0d2219a6/);
    assert.doesNotMatch(source('resources/views/auth/login.blade.php'), /autofocus/);
});

test('login image reference uses an ivory split card, campus watermark and green/gold waves without changing auth', () => {
    const view = source('resources/views/auth/login.blade.php');
    const css = source('public/css/selected-reworks.css');
    assert.match(view, /class="institutional-login-stage"/);
    assert.match(view, /class="institutional-input-icon" aria-hidden="true"/);
    assert.doesNotMatch(view, /institutional-window/);
    assert.match(css, /body \.institutional-login\{[^}]*max-width:1300px[^}]*border-radius:36px/);
    assert.match(css, /body \.institutional-login-stage\{[^}]*radial-gradient/);
    assert.match(css, /body \.institutional-login-stage\{[^}]*login-waves\.svg/);
    assert.match(css, /body \.institutional-login::before\{[^}]*login-campus\.svg/);
    assert.match(css, /body \.institutional-visual\{display:none\}/);
    assert.doesNotMatch(view, /name="password"[^>]*value=/);
    assert.doesNotMatch(view, /admin@test\.com/);
});

test('Focused logout is a state-specific skin and retains native form confirmation', () => {
    const runtime = source('public/js/uim-confirm.js');
    assert.match(runtime, /confirmRoot\.dataset\.presentation = state\.icon === 'logout' \? 'focused-logout' : 'default'/);
    assert.match(runtime, /form\.requestSubmit\(e\.submitter\)/);
    const topbar = source('resources/views/components/topbar.blade.php');
    assert.match(topbar, /data-confirm-title="Log out\?"/);
    assert.match(topbar, /data-confirm-action="Log out"/);
    assert.match(topbar, /@csrf/);
});

test('selected rework assets are last-loaded/versioned and never restyle the folder workspace', () => {
    const layout = source('resources/views/layouts/base.blade.php');
    assert.ok(layout.indexOf("asset('css/selected-reworks.css')") > layout.indexOf("asset('css/v26.css')"));
    assert.match(layout, /filemtime\(public_path\('css\/selected-reworks\.css'\)\)/);
    const css = source('public/css/selected-reworks.css');
    assert.doesNotMatch(css, /folder-workspace|folder-sidebar|workspace-nav|docGrid|quick-actions/);
    assert.match(css, /html\[data-uim-shell=portal\].*\.page-head\.page-head-editorial/);
    assert.match(source('public/css/modal-reference.css'), /#uimConfirmModal\[data-presentation=focused-logout\]/);
});
