<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Frontend conventions guardrails (see docs/FRONTEND-CONVENTIONS.md).
 * Scans Blade SOURCES so future work cannot silently skip the lazy-loading
 * convention: no raw <img> without loading/dimensions, at most one priority
 * image per page, and the known heavy panels wrapped in x-ui.lazy-section.
 */
class FrontendConventionsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> path => source without <script> blocks */
    private function viewSources(): array
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );
        $sources = [];
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $rel = substr($file->getPathname(), strlen(resource_path('views')) + 1);
            $src = file_get_contents($file->getPathname());
            // Client-rendered <img> strings inside page scripts already carry
            // their own loading/fallback handling; the convention governs
            // server-rendered markup.
            $src = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $src);
            $sources[$rel] = $src;
        }

        return $sources;
    }

    public function test_no_raw_img_without_loading_and_dimensions(): void
    {
        $offenders = [];
        foreach ($this->viewSources() as $rel => $src) {
            // The component itself builds the tag dynamically; everything
            // else must go through <x-ui.img>.
            if (str_starts_with($rel, 'components'.DIRECTORY_SEPARATOR.'ui'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (preg_match_all('/<img\b[^>]*>/si', $src, $m)) {
                foreach ($m[0] as $tag) {
                    if (! str_contains($tag, 'loading=') || ! str_contains($tag, 'width=')) {
                        $offenders[] = $rel.': '.substr($tag, 0, 80);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, 'Raw <img> without loading/dimensions. Use <x-ui.img>.');
    }

    public function test_at_most_one_priority_image_per_page(): void
    {
        $offenders = [];
        foreach ($this->viewSources() as $rel => $src) {
            if (str_starts_with($rel, 'components'.DIRECTORY_SEPARATOR.'ui'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            preg_match_all('/<x-ui\.img\b[^>]*>/si', $src, $m);
            $priority = count(array_filter($m[0], fn ($tag) => str_contains($tag, 'priority')));
            if ($priority > 1) {
                $offenders[] = $rel.": {$priority} priority images";
            }
        }

        $this->assertSame([], $offenders, 'Only one priority (LCP) image per page.');
    }

    public function test_font_stylesheet_never_blocks_first_paint(): void
    {
        // The Google Fonts CSS must load async (external media swap) with a
        // noscript fallback — never as a render-blocking stylesheet or inline handler.
        foreach (['layouts/base.blade.php', 'uim-alternative.blade.php'] as $rel) {
            $orig = file_get_contents(resource_path('views'.DIRECTORY_SEPARATOR.$rel));
            // The noscript fallback is render-blocking by design (no JS to
            // swap with); only the primary tag must be async.
            $src = preg_replace('/<noscript>.*?<\/noscript>/si', '', $orig);
            preg_match_all('/<link[^>]*fonts\.googleapis\.com\/css2[^>]*>/', $src, $m);
            $this->assertNotEmpty($m[0], "{$rel} must load the font CSS.");
            foreach ($m[0] as $tag) {
                $this->assertStringContainsString('media="print"', $tag, "{$rel}: font CSS must be async.");
                $this->assertStringContainsString('data-font-stylesheet', $tag, "{$rel}: font CSS must use the external media-swap hook.");
            }
            $this->assertStringContainsString(
                '<noscript><link href="https://fonts.googleapis.com/css2',
                $orig,
                "{$rel} must keep a noscript font fallback."
            );
        }

        $runtime = file_get_contents(public_path('js/csp-dom.js'));
        $this->assertStringContainsString('[data-font-stylesheet]', $runtime);
        $this->assertStringContainsString("link.media = 'all'", $runtime);
    }

    public function test_shared_interaction_feedback_respects_reduced_motion(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/base.blade.php'));

        $this->assertStringContainsString('.btn:not(:disabled):active', $layout);
        $this->assertStringContainsString('.sidebar-backdrop{position:fixed', $layout);
        $this->assertStringContainsString('html.sidebar-open .sidebar-backdrop{opacity:1}', $layout);
        $this->assertStringContainsString('.notif-panel[hidden]{display:none;opacity:0;transform:translateY(-3px)}', $layout);
        $this->assertStringContainsString('@media(prefers-reduced-motion:reduce)', $layout);
        $this->assertStringContainsString('transition:opacity .14s ease,transform .14s ease', $layout);
    }

    public function test_modal_history_uses_stacked_shared_entries_without_connector_lines(): void
    {
        $css = file_get_contents(public_path('css/ui.css'));
        $this->assertStringContainsString('.ui-history{list-style:none;display:grid;gap:.75rem;margin:0;padding:0}', $css);
        $this->assertStringContainsString('.ui-history-item{display:grid;grid-template-columns:.5rem minmax(0,1fr);', $css);
        $this->assertStringNotContainsString('.ui-history-item::before', $css);
    }

    public function test_modal_shell_has_shared_size_variants_and_internal_scroll(): void
    {
        $component = file_get_contents(resource_path('views/components/modal.blade.php'));
        $this->assertStringContainsString("'size' => null", $component);
        $this->assertStringContainsString('uim-modal-size-', $component);
        $this->assertStringContainsString("in_array(\$size, ['small', 'default', 'large'], true)", $component);
        $css = file_get_contents(public_path('css/ui.css'));
        $this->assertStringContainsString('body .uim-modal-panel{position:relative;display:flex;flex-direction:column;', $css);
        $this->assertStringContainsString('body .uim-modal-panel.uim-modal-size-small{width:min(100%,26rem);max-width:26rem}', $css);
        $this->assertStringContainsString('body .uim-modal-panel.uim-modal-size-default{width:min(100%,44rem);max-width:44rem}', $css);
        $this->assertStringContainsString('body .uim-modal-panel.uim-modal-size-large{width:min(100%,72rem);max-width:72rem;', $css);
        $this->assertStringContainsString('body .uim-modal-panel.document-modal-panel{width:min(100%,54rem);max-width:54rem}', $css);
        $this->assertStringContainsString('body .uim-modal-panel.guest-request-modal{width:min(100%,58rem);max-width:58rem}', $css);
        $this->assertStringContainsString('body .uim-modal-body{margin:0;padding:1.25rem;overflow:auto;overscroll-behavior:contain', $css);
        $base = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/\.guest-request-modal\{[^}]*\b(?:width|max-width):/', $base);
        $this->assertStringNotContainsString('body .cr-modal .cr-modal-panel{width:', $css);
        $documents = file_get_contents(resource_path('views/documents/_detail-modal.blade.php'));
        $committeeRequests = file_get_contents(resource_path('views/committee-requests/_details.blade.php'));
        $this->assertStringContainsString('<x-modal', $documents);
        $this->assertStringContainsString('<x-modal', $committeeRequests);
        $this->assertStringContainsString('size="large"', $documents);
        $this->assertStringContainsString('size="large"', $committeeRequests);
        $this->assertStringNotContainsString('<div class="uim-modal"', $documents);
        $this->assertStringNotContainsString('<div class="uim-modal cr-modal"', $committeeRequests);
    }

    public function test_modal_histories_use_the_shared_history_entry_component(): void
    {
        foreach ([
            'documents/_detail-modal.blade.php',
            'committee-requests/_details.blade.php',
            'guest-requests/_details.blade.php',
            'requests/_detail-modal.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path('views/'.$view));
            $this->assertStringContainsString('<x-ui.history-entry', $source, $view);
        }

        $this->assertFileExists(resource_path('views/components/ui/history-entry.blade.php'));
    }

    public function test_heavy_panels_use_lazy_sections(): void
    {
        $required = [
            'member'.DIRECTORY_SEPARATOR.'requests.blade.php' => 1,
            'admin'.DIRECTORY_SEPARATOR.'requests.blade.php' => 1,
            'uim-alternative.blade.php' => 3,
        ];
        foreach ($required as $rel => $min) {
            $src = file_get_contents(resource_path('views'.DIRECTORY_SEPARATOR.$rel));
            $this->assertGreaterThanOrEqual(
                $min,
                substr_count($src, '<x-ui.lazy-section'),
                "{$rel} must wrap heavy panels in <x-ui.lazy-section>."
            );
        }
    }

    public function test_portal_neutral_surfaces_stay_scoped_to_layout_shell(): void
    {
        $base = file_get_contents(resource_path('views/layouts/base.blade.php'));
        // Neutral portal tokens (including the explicit --card-bg re-pin, which
        // does not follow the body-level --surface override) must stay scoped
        // to body:has(.layout) so the public site keeps its warm palette.
        $this->assertStringContainsString(
            'body:has(.layout){--paper:#fff;--paper-2:#F1F2F1;--card:#fff;--surface:#fff;--card-bg:#fff}',
            $base
        );
        $this->assertStringNotContainsString('.sidebar{--paper:#F7F3EB', $base);
    }

    public function test_public_landing_keeps_warm_palette_outside_portal_scope(): void
    {
        $landing = file_get_contents(resource_path('views/uim-alternative.blade.php'));
        $this->assertStringContainsString('--paper-2:#EFE8D7', $landing);
        $this->assertSame(
            0,
            preg_match('/class="[^"]*\blayout\b[^"]*"/', $landing),
            'The public landing must not render a .layout shell: it would activate the portal neutral override.'
        );
    }

    public function test_avatar_fallbacks_use_no_brown_hues(): void
    {
        $avatar = file_get_contents(resource_path('views/components/avatar.blade.php'));
        $this->assertStringNotContainsString('[30, 32, 22]', $avatar);
    }

    public function test_member_portal_uses_full_width_canvas_inside_app_shell(): void
    {
        $base = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $this->assertStringContainsString(
            'body:has(.layout) .wrap{max-width:none}',
            $base
        );
    }

    public function test_overflow_wrap_anywhere_is_reserved_for_unbreakable_tokens(): void
    {
        // The global text default is overflow-wrap:break-word. `anywhere` also
        // shrinks min-content and can break ordinary words mid-token, so it is
        // reserved for genuinely unbreakable content: document filenames/MIME,
        // machine reference tokens, and mail/contact links. Everything else
        // uses break-word (see docs/FRONTEND-CONVENTIONS.md).
        $allowed = [
            '.cr-token',
            '.cr-file-caption',
            '.cr-audit-value',
            '.document-mime',
            '.utility a',
            '.drawer-meta a',
            '.member-card a.btn[href^="mailto:"]',
        ];

        $files = [
            public_path('css/ui.css'),
            resource_path('views/layouts/base.blade.php'),
            resource_path('views/uim-alternative.blade.php'),
        ];

        $offenders = [];
        foreach ($files as $file) {
            foreach (file($file, FILE_IGNORE_NEW_LINES) as $i => $line) {
                if (! preg_match('/overflow-wrap:\s*anywhere/', $line)) {
                    continue;
                }

                $allowedLine = false;
                foreach ($allowed as $selector) {
                    if (str_contains($line, $selector)) {
                        $allowedLine = true;
                        break;
                    }
                }

                if (! $allowedLine) {
                    $offenders[] = basename($file).':'.($i + 1).' '.trim($line);
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'overflow-wrap:anywhere is reserved for unbreakable tokens/links; use break-word for prose.'
        );
    }

    public function test_horizontal_scrollers_allow_vertical_overscroll(): void
    {
        $sources = [
            public_path('css/ui.css'),
            resource_path('views/layouts/base.blade.php'),
        ];
        $source = implode("\n", array_map(fn (string $path): string => file_get_contents($path), $sources));

        $this->assertStringContainsString('.table-scroll{overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;overscroll-behavior-y:auto;', $source);
        $this->assertDoesNotMatchRegularExpression('/(?:\.table-scroll|\.document-modal-tabs|\.cms-nav|\.ui-tabs|\.cr-file-tabs)\{[^}]*overscroll-behavior:contain/', $source);
        $this->assertDoesNotMatchRegularExpression('/(?:\.table-scroll|\.document-modal-tabs|\.cms-nav|\.ui-tabs|\.cr-file-tabs)\{[^}]*overflow-x:auto[^}]*overscroll-behavior-y:(?!auto)[^;}]+/', $source);
    }

    public function test_header_search_peer_preserves_filter_state_without_a_second_request_pipeline(): void
    {
        $module = file_get_contents(public_path('js/pages/header-search.js'));
        $this->assertStringContainsString('form.dataset.syncTarget', $module);
        $this->assertStringContainsString('peer.requestSubmit()', $module);
        $this->assertStringContainsString('data-header-search', file_get_contents(public_path('js/ui.js')));
        $this->assertStringNotContainsString('topbar-search-slot', file_get_contents(resource_path('views/components/topbar.blade.php')));
        $appShell = file_get_contents(resource_path('views/components/app-shell.blade.php'));
        $this->assertStringNotContainsString("document.querySelector('[data-page-search]')", $appShell);
        $this->assertStringNotContainsString('if (source) source.remove()', $appShell);
        $this->assertStringContainsString('data-topbar-mounted', $appShell);
        $this->assertStringContainsString('data-topbar-owner', $appShell);
        $this->assertStringContainsString('controlKey(control)', $appShell);
        $this->assertStringContainsString('hasIncomingReplacement', $appShell);
        $this->assertStringContainsString('page-search-source', file_get_contents(resource_path('views/layouts/base.blade.php')));
        $this->assertStringContainsString("control.type === 'hidden'", $module);
        $this->assertStringContainsString('peer.appendChild(control.cloneNode(true))', $module);

        $modalRuntime = file_get_contents(public_path('js/uim-confirm.js'));
        $this->assertStringContainsString("getComputedStyle(html).scrollbarGutter.indexOf('stable') !== -1", $modalRuntime);
        $this->assertStringContainsString('stableGutter ? 0 : Math.max(0, measured - afterLock)', $modalRuntime);

        $views = [
            'admin/requests.blade.php' => 'data-async-filter',
            'member/requests.blade.php' => 'name="tab" value="{{ $tab }}"',
            'admin/committee-requests.blade.php' => 'name="overdue" value="1"',
            'member/committee-requests.blade.php' => 'name="overdue" value="1"',
            'guest-requests/index.blade.php' => 'data-guest-filters',
            'admin/members.blade.php' => 'data-member-filters',
        ];

        foreach ($views as $view => $preservedState) {
            $source = file_get_contents(resource_path('views/'.$view));
            $this->assertStringContainsString('data-header-search', $source, $view);
            $this->assertStringContainsString('data-page-search', $source, $view.' search is mounted in the topbar');
            $this->assertStringContainsString('data-sync-target=', $source, $view.' stays synced to its own filter form');
            $this->assertStringContainsString($preservedState, $source, $view.' must retain or synchronize its state');
        }
        foreach (['admin/documents.blade.php', 'member/documents.blade.php'] as $view) {
            $source = file_get_contents(resource_path('views/'.$view));
            $this->assertStringContainsString('data-document-search', file_get_contents(resource_path('views/documents/_folder-browser.blade.php')), $view.' uses the workspace search control');
            $this->assertStringNotContainsString('data-header-search', $source, $view.' is not mounted through the portal header search');
        }
        $this->assertStringNotContainsString('data-header-search', file_get_contents(resource_path('views/components/page-header.blade.php')), 'The header component must stay page/section scoped.');
    }

    public function test_control_free_sections_do_not_assign_contextual_controls(): void
    {
        foreach ([
            'admin/content.blade.php',
            'member/dashboard.blade.php',
            'member/tasks.blade.php',
            'member/profile.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path('views/'.$view));
            $this->assertStringNotContainsString('data-topbar-control', $source, $view.' must not leak contextual controls');
        }
        // The admin dashboard owns exactly one contextual control: its workload filter menu (9ce72ee).
        $dashboard = file_get_contents(resource_path('views/admin/dashboard.blade.php'));
        $this->assertSame(1, substr_count($dashboard, 'data-topbar-control'));
        $this->assertStringContainsString('data-topbar-control data-workload-menu', $dashboard);
    }

    public function test_page_headers_use_accessible_information_popovers(): void
    {
        $header = file_get_contents(resource_path('views/components/page-header.blade.php'));
        $component = file_get_contents(resource_path('views/components/ui/info-popover.blade.php'));
        $module = file_get_contents(public_path('js/pages/info-popover.js'));

        $this->assertStringContainsString('class="page-header-help" role="note"', $header);
        $this->assertStringContainsString('data-info-trigger', $component);
        $this->assertStringContainsString('aria-controls', $component);
        $this->assertStringContainsString('aria-expanded', $component);
        $this->assertStringContainsString('data-info-panel', $component);
        $this->assertStringContainsString('Escape', $module);
        $this->assertStringContainsString('trigger.focus()', $module);
        $this->assertStringContainsString("'info-popover.js'", file_get_contents(public_path('js/ui.js')));
    }

    public function test_admin_documents_use_folder_browser_as_the_only_view(): void
    {
        $view = file_get_contents(resource_path('views/admin/documents.blade.php'));

        $this->assertStringNotContainsString('document-view-switcher', $view);
        $this->assertStringNotContainsString("request('view'", $view);
        $this->assertStringContainsString("@include('documents._folder-browser'", $view);
        $this->assertStringContainsString("@include('documents._results'", file_get_contents(resource_path('views/documents/_folder-browser.blade.php')));
    }

    public function test_member_documents_use_folder_browser_without_legacy_view_controls(): void
    {
        $memberView = file_get_contents(resource_path('views/member/documents.blade.php'));
        $folderBrowser = file_get_contents(resource_path('views/documents/_folder-browser.blade.php'));

        $this->assertStringContainsString("@include('documents._folder-browser'", $memberView);
        $this->assertStringNotContainsString('Card view', $memberView);
        $this->assertStringNotContainsString('label="Document view"', $memberView);
        $this->assertStringContainsString('data-document-view="{{ $viewKey }}"', $folderBrowser);
        $this->assertStringContainsString('data-document-search', $folderBrowser);
    }

    public function test_admin_all_documents_lists_the_filtered_document_scope_inside_the_folder_browser(): void
    {
        $admin = new User;
        $admin->name = 'All Documents Administrator';
        $admin->email = 'all-documents-admin@example.test';
        $admin->password = 'test-password';
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
        $this->createDocument('Visible all-location record', 'cfim');
        $this->createDocument('Different committee record', 'chear');

        $all = $this->actingAs($admin)->get(route('admin.documents'))
            ->assertOk()
            ->assertSee('Visible all-location record')
            ->assertSee('Different committee record')
            ->assertSee('Sort documents', false)
            ->getContent();

        $this->assertStringNotContainsString('Card view', $all);
        $this->assertStringNotContainsString('Select a committee, Council Shared, My folders, or Unfiled location', $all);

        $filtered = $this->actingAs($admin)->get(route('admin.documents', ['committee' => 'cfim']))
            ->assertOk()
            ->assertSee('Visible all-location record')
            ->getContent();

        $this->assertStringNotContainsString('Different committee record', $filtered);

        $empty = $this->actingAs($admin)->get(route('admin.documents', ['q' => 'no-such-document']))
            ->assertOk()
            ->getContent();

    }

    public function test_member_shared_and_queue_remain_cross_folder_document_lists(): void
    {
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
        ]);

        $shared = $this->actingAs($member)->get(route('member.documents', ['tab' => 'shared']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('document-results', $shared);

        $queue = $this->actingAs($member)->get(route('member.documents', ['tab' => 'queue']))
            ->assertOk()
            ->getContent();

    }

    private function createDocument(string $title, string $committee): Document
    {
        $document = new Document;
        $document->committee_key = $committee;
        $uploader = new User;
        $uploader->name = 'Document Test Uploader';
        $uploader->email = 'uploader-'.strtolower(str_replace(' ', '-', $title)).'@example.test';
        $uploader->password = 'test-password';
        $uploader->role = User::ROLE_MEMBER;
        $uploader->committee_key = $committee;
        $uploader->save();
        $document->uploaded_by = $uploader->id;
        $document->title = $title;
        $document->original_name = strtolower(str_replace(' ', '-', $title)).'.pdf';
        $document->stored_path = 'tests/'.strtolower(str_replace(' ', '-', $title)).'.pdf';
        $document->mime_type = 'application/pdf';
        $document->size = 10;
        $document->hash = hash('sha256', $title);
        $document->status = 'approved';
        $document->save();

        return $document;
    }

    public function test_status_badge_contract_keeps_long_labels_inside_the_pill(): void
    {
        $base = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $badge = file_get_contents(resource_path('views/components/ui/status-badge.blade.php'));

        $this->assertStringContainsString('min-width:0;max-width:100%', $base);
        $this->assertStringContainsString('line-height:1.25', $base);
        $this->assertStringContainsString('white-space:normal;overflow-wrap:break-word', $base);
        $this->assertStringContainsString('flex:0 0 .9rem', $base);
        $this->assertStringContainsString('str_replace(\'_\', \' \', $status)', $badge);
        $this->assertStringContainsString(':label="$req->lifecycleLabel()"', file_get_contents(resource_path('views/requests/_card.blade.php')));
    }

    public function test_section_primary_actions_are_available_in_contextual_quick_actions(): void
    {
        $adminDocuments = file_get_contents(resource_path('views/admin/documents.blade.php'));
        $adminMembers = file_get_contents(resource_path('views/admin/members.blade.php'));
        $memberDocuments = file_get_contents(resource_path('views/member/documents.blade.php'));
        $memberRequests = file_get_contents(resource_path('views/member/requests.blade.php'));
        $memberCommitteeRequests = file_get_contents(resource_path('views/member/committee-requests.blade.php'));

        $this->assertDoesNotMatchRegularExpression('/<x-slot:actions>.*?data-open-modal="uploadModal".*?<\/x-slot:actions>/s', $adminDocuments);
        $this->assertDoesNotMatchRegularExpression('/<x-slot:actions>.*?Upload document.*?<\/x-slot:actions>/s', $memberDocuments);
        $this->assertStringContainsString('Add member', $adminMembers);
        $this->assertStringNotContainsString('class="btn btn-primary" href="{{ route(\'admin.members.create\') }}"', $adminMembers);
        $this->assertDoesNotMatchRegularExpression('/<x-slot:actions>.*?New request.*?<\/x-slot:actions>/s', $memberRequests);

        $this->assertStringContainsString("@include('documents._upload-modal'", $adminDocuments);
        $this->assertStringContainsString("@include('documents._upload-modal'", $memberDocuments);
        $this->assertStringContainsString("@can('manageMembers', \\App\\Models\\User::class)", $adminMembers);
        $this->assertStringContainsString("@can('createRequest', \\App\\Models\\DocumentRequest::class)", $memberRequests);
        $this->assertStringContainsString("@can('createOffer', \\App\\Models\\DocumentRequest::class)", $memberRequests);
        $this->assertStringContainsString("@can('create', \\App\\Models\\CommitteeRequest::class)", $memberCommitteeRequests);
        $this->assertStringContainsString('<x-ui.filter-card label="Filters" label-id="reqFiltersLabel" data-topbar-control>', $memberRequests);
        $this->assertStringContainsString('route(\'admin.members.create\')', $adminMembers);
        // The quick action opens the request dialog directly (gated by the same @can as the page).
        $this->assertMatchesRegularExpression("/@can\\('createRequest'.*?class=\"qa-item\" data-open-modal=\"newRequestModal\"/s", $memberRequests);
        $this->assertStringContainsString('route(\'admin.members\')', $adminMembers);
        $this->assertStringContainsString('route(\'member.requests\')', $memberRequests);
        $this->assertStringContainsString('route(\'member.committee-requests\')', $memberCommitteeRequests);
    }

    public function test_request_lists_use_compact_single_column_rows(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/base.blade.php'));

        $compact = preg_replace('/\s+/', '', $layout);
        $this->assertStringContainsString('.request-list{display:grid;grid-template-columns:minmax(0,1fr);gap:.5rem}', $compact);
        $this->assertStringContainsString('.request-card{grid-template-columns:minmax(0,1fr)auto', $compact);
        $this->assertStringContainsString('.cr-card-title', $layout);
        $this->assertMatchesRegularExpression('/\.document-card\{display:grid;grid-template-columns:3\.5remminmax\(0,1fr\)/', $compact);
    }

    public function test_filter_grid_uses_consistent_control_and_action_alignment(): void
    {
        $layout = preg_replace('/\s+/', '', file_get_contents(resource_path('views/layouts/base.blade.php')));
        $requestFilters = file_get_contents(resource_path('views/admin/requests.blade.php'));

        $this->assertStringContainsString('min-height:2.75rem;height:2.75rem', $layout);
        $this->assertStringContainsString('align-items:end;gap:.5rem', $layout);
        $this->assertStringContainsString('font-weight:500;line-height:1.25;color:var(--ink-soft)', $layout);
        $this->assertDoesNotMatchRegularExpression('/<divclass="filter-actions">\s*<labelclass="filter-check"/', $requestFilters);
    }

    public function test_guest_request_dialog_remains_bounded_scrollable_and_closeable(): void
    {
        $view = file_get_contents(resource_path('views/guest-requests/_results.blade.php'));
        $details = file_get_contents(resource_path('views/guest-requests/_details.blade.php'));
        $style = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $css = file_get_contents(public_path('css/ui.css'));

        $this->assertStringContainsString('panel-class="guest-request-modal"', $view);
        $this->assertStringContainsString('<x-modal id="guest-request-', $view);
        $this->assertStringContainsString('data-close-modal', file_get_contents(resource_path('views/components/modal.blade.php')));
        $this->assertStringContainsString('body .uim-modal-panel.guest-request-modal{width:min(100%,58rem);max-width:58rem}', $css);
        $this->assertStringContainsString('.guest-detail-layout{display:grid;gap:.8rem;min-width:0}', $style);

        // The dialog is tabbed on the shared modal-tab contract, and only the
        // active panel scrolls vertically, so the shell never shifts or gains a
        // horizontal scrollbar (see docs/agents/frontend.md).
        $this->assertStringContainsString('data-doc-tabs', $details);
        $this->assertStringContainsString('data-doc-panel="summary"', $details);
        $this->assertStringContainsString('.guest-request-modal-panel{', $style);
        $this->assertStringContainsString('overflow-y:auto;overflow-x:hidden', $style);
        $this->assertStringContainsString('.guest-request-modal-panel[hidden]{display:none}', $style);

        // Unbreakable requester emails/reference tokens must wrap inside their
        // cell instead of sizing it to max-content (the overflow root cause).
        $this->assertStringContainsString('.guest-summary-grid>div{display:grid;grid-template-columns:minmax(0,1fr)', $style);
        $this->assertStringContainsString('.guest-summary-grid>div>*{min-width:0;overflow-wrap:break-word}', $style);

        // A tab is only rendered when it has something to show (same rule as the
        // document dialog), so an approved/verified request never opens a blank
        // "Review & approval" tab. The guard must name every ability the panel
        // renders; adding an action to the panel without extending the guard
        // reintroduces the empty tab.
        $guardStart = strpos($details, '$reviewActions = ');
        $this->assertNotFalse($guardStart, 'review action list is declared');
        $guardBlock = substr($details, $guardStart, (int) strpos($details, '@endphp', $guardStart) - $guardStart);
        $this->assertStringContainsString('$canReview = ', $guardBlock, 'review guard is computed next to the action list');
        foreach (['claim', 'forward', 'approve', 'corrections', 'reject', 'assignTrackingNumber', 'confirmEmail'] as $ability) {
            $this->assertStringContainsString("'{$ability}'", $guardBlock, "review guard covers {$ability}");
        }
        $this->assertStringContainsString('collect(array_keys($reviewActions))', $guardBlock, 'guard reuses the rendered action list');
        $this->assertSame(2, substr_count($details, '@if($canReview)'), 'review tab and panel are both guarded');
        $this->assertGreaterThan($guardStart, strpos($details, 'data-doc-tab="review"'));
        $this->assertGreaterThan($guardStart, strpos($details, 'data-doc-panel="review"'));
    }
}
