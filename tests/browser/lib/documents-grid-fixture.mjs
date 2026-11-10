// Offline Documents grid fixture mirroring components/documents/folder-card.blade.php,
// documents/_card.blade.php, file-icon and ui.status-badge output. Inert; no app/DB/HTTP.
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../../${path}`, import.meta.url), 'utf8');

export function documentsStyles() {
  const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
  const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
  // Same order base.blade.php loads them for the Files shell.
  const sheets = ['ui', 'sidebar', 'selected-reworks', 'documents-workspace-v2', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'];
  return `${legacy}\n${sheets.map(name => read(`public/css/${name}.css`)).join('\n')}`;
}

const svg = inner => `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">${inner}</svg>`;
const folderPath = '<path d="M20 20H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5l2 2h9a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2Z" />';
const fileIcon = kind => `<span class="docs-file-icon docs-file-icon--${kind}" aria-hidden="true">${svg('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6" />')}</span>`;
const folderIcon = shared => `<span class="docs-file-icon docs-file-icon--folder" aria-hidden="true">${svg(folderPath + (shared ? '<path d="m9 13 2 2 4-4" />' : ''))}</span>`;
const menu = name => `<details class="document-item-menu"><summary aria-label="Actions for ${name}" title="Actions">${svg('<circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>')}</summary><div class="document-item-menu-popover" role="menu"><a role="menuitem" href="#offline">Download</a></div></details>`;
const badgeClass = { draft:'is-draft', pending_review:'is-pending', approved:'is-approved', revision_required:'is-revision' };
const badgeLabel = { draft:'Draft', pending_review:'Pending review', approved:'Approved', revision_required:'Revision required' };
const badge = status => `<span class="status-badge ${badgeClass[status]}">${svg('<circle cx="12" cy="12" r="9"/>')}<span>${badgeLabel[status]}</span></span>`;

export const folders = [
  { id:1, name:'Project proposals 2026', scope:'CFIM', count:12, shared:false },
  { id:2, name:'Council Shared resources', scope:'Council Shared', count:3, shared:true, cls:' docs-card--shared' },
  { id:3, name:'Slot 04 working files', scope:'CAMS — DEMO / UNVERIFIED slot 04', count:0, shared:false, cls:' docs-card--demo' },
];
export const documents = [
  { id:11, title:'Budget request — Health Week 2026.pdf', ext:'PDF', kind:'pdf', size:'412 KB', status:'pending_review', committee:'CFIM', restricted:true, shares:0 },
  { id:12, title:'Minutes.docx', ext:'DOCX', kind:'text', size:'38 KB', status:'approved', committee:'CHEAR', restricted:false, shares:2 },
  { id:13, title:'Attendance sheet for the general assembly held in the main auditorium.xlsx', ext:'XLSX', kind:'sheet', size:'1.2 MB', status:'revision_required', committee:'CADS', restricted:false, shares:0 },
  { id:14, title:'Poster draft.png', ext:'PNG', kind:'image', size:'2.4 MB', status:'draft', committee:'CFIM', restricted:false, shares:0 },
];

export const folderCard = f => `<article class="docs-card docs-card--folder explorer-entry${f.cls || ''}" data-explorer-folder data-explorer-entry data-entry-kind="folder" data-folder-id="${f.id}" data-folder-name="${f.name}"><a class="docs-folder-link" href="#offline-folder-${f.id}" title="${f.name}">${folderIcon(f.shared)}<span class="docs-card-name">${f.name}</span></a><div class="docs-folder-meta"><span>${f.scope}</span><span>${f.count} ${f.count === 1 ? 'file' : 'files'}</span></div>${menu(f.name)}</article>`;
export const fileCard = d => `<article class="docs-card docs-card--file explorer-entry" data-explorer-item data-explorer-entry data-entry-kind="document" data-document-id="${d.id}" tabindex="0" aria-label="${d.title}, ${d.ext}, ${d.size}"><div class="docs-card-icon" aria-hidden="true" data-file-type="${d.ext}">${fileIcon(d.kind)}</div><div class="docs-card-body"><h3 class="docs-card-name" title="${d.title}">${d.title}</h3><span class="docs-file-summary">${d.ext} · ${d.size}</span><div class="docs-card-badges"><span class="docs-card-committee">${d.committee}</span>${badge(d.status)}${d.restricted ? '<span class="docs-card-tag">Restricted</span>' : ''}${d.shares ? `<span class="docs-card-tag">Shared with ${d.shares}</span>` : ''}</div></div><dl class="docs-card-details"><div><dt>Size</dt><dd>${d.size}</dd></div></dl><div class="docs-card-actions" aria-label="Actions for ${d.title}">${menu(d.title)}</div></article>`;

export function documentsPage() {
  const grid = `<div class="docs-grid" data-document-grid data-document-view="grid"><h3 class="docs-group-heading">Folders <span>${folders.length} folders</span></h3>${folders.map(folderCard).join('')}<h3 class="docs-group-heading">Documents <span>${documents.length} files</span></h3>${documents.map(fileCard).join('')}</div>`;
  const address = '<nav class="explorer-address" aria-label="Documents toolbar"><div class="explorer-path-bar"><ol class="folder-breadcrumbs folder-breadcrumbs-list"><li><a class="explorer-home-link" href="#offline">Home</a></li><li><span aria-current="page">CFIM</span></li></ol></div></nav>';
  return `<div class="documents-page"><div class="folder-workspace"><div class="folder-main" data-folder-content><h1 class="visually-hidden">Documents</h1>${address}<section class="document-results docs-results" id="documentResults"><div class="docs-content" data-explorer-items><div class="docs-content-header"><h2 class="explorer-section-title" id="documents-heading">Files and folders</h2><span class="docs-result-count">3 folders · 4 documents</span></div>${grid}</div></section></div></div></div>`;
}

export function documentsShell(body) {
  return `<html data-uim-shell="workspace"><head><style>${documentsStyles()}</style></head><body><div class="layout layout--workspace"><div class="main"><header class="topbar-main"><div class="topbar-left"><a class="topbar-brand" href="#offline">CHS SC · UIM</a></div></header><main class="wrap workspace-wrap">${body}</main></div></div></body></html>`;
}
