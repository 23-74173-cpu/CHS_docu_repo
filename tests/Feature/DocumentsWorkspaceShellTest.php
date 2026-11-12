<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\User;
use App\Services\FolderProvisioner;
use App\Services\FolderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentsWorkspaceShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_documents_use_workspace_navigation_and_keep_other_pages_on_the_portal_shell(): void
    {
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
        ]);

        $documents = $this->actingAs($member)->get(route('member.documents'))
            ->assertOk()
            ->assertSee('data-uim-shell="workspace"', false)
            ->assertSee('data-open-modal="workspaceNavModal"', false)
            ->assertSee('id="workspaceNavModal"', false)
            ->assertSee('aria-label="Member navigation sections"', false)
            ->assertSee('href="'.route('member.dashboard').'"', false)
            ->assertSee('class="folder-locations"', false)
            ->assertDontSee('Card view')
            ->assertDontSee('id="appSidebar"', false)
            ->assertDontSee('id="sidebarToggle"', false)
            ->getContent();

        $this->assertStringContainsString('Home', $documents);
        $this->assertStringContainsString('folder-workspace', $documents);
        $this->assertStringContainsString('explorer-address', $documents);
        $this->assertStringContainsString('data-document-grid', file_get_contents(resource_path('views/documents/_results.blade.php')));
        // Folder tiles render through the folder-card component and its shared file icon.
        $this->assertStringContainsString('<x-documents.folder-card', file_get_contents(resource_path('views/documents/_results.blade.php')));
        $this->assertStringContainsString('<x-documents.file-icon folder', file_get_contents(resource_path('views/components/documents/folder-card.blade.php')));
        $this->assertStringContainsString('data-explorer-properties', file_get_contents(resource_path('views/documents/_folder-browser.blade.php')));
        $this->assertStringContainsString('data-document-view="{{ $viewKey }}"', file_get_contents(resource_path('views/documents/_folder-browser.blade.php')));
        $this->assertStringContainsString('data-document-search', $documents);
        $this->assertStringContainsString('data-workspace-refresh', $documents);
        $this->assertStringContainsString('data-view-menu', $documents);
        $this->assertStringContainsString('data-actions-menu', $documents);
        $this->assertStringContainsString('explorer-view-controls', $documents);
        $this->assertStringContainsString('aria-label="View options"', $documents);
        // Back/forward use browser history (verified by phase8-folder-history); the toolbar's
        // folder-navigation group holds the Locations opener next to the breadcrumb path.
        $folderBrowser = file_get_contents(resource_path('views/documents/_folder-browser.blade.php'));
        $this->assertStringContainsString('role="group" aria-label="Folder navigation"', $folderBrowser);
        $this->assertStringContainsString('data-explorer-breadcrumbs aria-label="Folder path"', $folderBrowser);
        $this->assertStringContainsString('tab-properties', file_get_contents(resource_path('views/documents/_detail-modal.blade.php')));
        $this->assertStringContainsString('detailsButton.click()', file_get_contents(public_path('js/pages/document-filter.js')));
        $this->assertStringContainsString('data-explorer-open-details', file_get_contents(resource_path('views/documents/_card.blade.php')));
        $this->assertStringContainsString('contextmenu', file_get_contents(public_path('js/pages/document-filter.js')));
        $this->assertStringContainsString('class="docs-list__header" aria-hidden="true"', file_get_contents(resource_path('views/documents/_results.blade.php')));
        $this->assertStringContainsString('data-explorer-status-count', $documents);
        $this->assertStringContainsString('data-document-search', $documents);
        $this->assertStringContainsString('data-pinned-folders', $documents);
        $this->assertStringContainsString('dataset.workspaceCsrf', file_get_contents(public_path('js/pages/document-filter.js')));
        $this->assertStringContainsString('visibleReturnFolder', file_get_contents(app_path('Http/Controllers/FolderController.php')));
        $this->assertStringContainsString('data-explorer-entry', file_get_contents(resource_path('views/documents/_results.blade.php')));
        $this->assertStringNotContainsString('No subfolders here yet', $documents);
        $this->assertStringNotContainsString('data-qa-root', $documents);
        $this->assertStringNotContainsString('class="folder-toolbar"', $documents);
        $this->assertStringContainsString('My tasks', $documents);
        $this->assertSame(1, substr_count($documents, 'data-open-modal="workspaceNavModal"'));

        $this->actingAs($member)->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('data-uim-shell="portal"', false)
            ->assertSee('id="appSidebar"', false)
            ->assertSee('id="sidebarToggle"', false)
            ->assertDontSee('id="workspaceNavModal"', false);
    }

    public function test_admin_documents_use_role_filtered_workspace_navigation(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $documents = $this->actingAs($admin)->get(route('admin.documents'))
            ->assertOk()
            ->assertSee('data-uim-shell="workspace"', false)
            ->assertSee('data-open-modal="workspaceNavModal"', false)
            ->assertSee('id="workspaceNavModal"', false)
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Documents', false)
            ->assertDontSee('id="appSidebar"', false)
            ->assertDontSee('id="sidebarToggle"', false)
            ->getContent();

        $this->assertStringNotContainsString('Workflow authorities', $documents);
        $this->assertStringNotContainsString('Card view', $documents);
        $this->assertStringContainsString('aria-label="Document view"', $documents);
        $this->assertStringContainsString('explorer-address', $documents);
        $this->assertStringContainsString('data-document-sort', file_get_contents(resource_path('views/documents/_folder-browser.blade.php')));
        $this->assertStringContainsString('data-document-view="{{ $viewKey }}"', file_get_contents(resource_path('views/documents/_folder-browser.blade.php')));
    }

    public function test_member_folder_urls_keep_folder_navigation_without_legacy_view_tabs(): void
    {
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
        ]);

        $folder = Folder::query()->create([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => 'cfim',
            'owner_id' => null,
            'parent_id' => null,
            'name' => 'Member committee folder',
            'name_normalized' => FolderProvisioner::normalizeName('Member committee folder'),
            'created_by' => $member->id,
        ]);
        FolderService::create($member, $folder, 'Child folder');

        $this->actingAs($member)->get(route('member.documents', ['folder' => $folder->id, 'view' => 'cards']))
            ->assertOk()
            ->assertSee('folder-workspace', false)
            ->assertSee('folder-locations', false)
            ->assertSee('aria-label="Folder path"', false)
            ->assertSee('data-explorer-folder', false)
            ->assertSee('data-explorer-entry', false)
            ->assertSee('data-explorer-properties', false)
            ->assertDontSee('Card view')
            ->assertSee('data-document-view="grid"', false);
    }

    public function test_admin_folder_urls_do_not_render_legacy_view_tabs(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $folder = Folder::query()->create([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => 'cfim',
            'owner_id' => null,
            'parent_id' => null,
            'name' => 'Admin committee folder',
            'name_normalized' => FolderProvisioner::normalizeName('Admin committee folder'),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('admin.documents', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('folder-workspace', false)
            ->assertSee('folder-locations', false)
            ->assertSee('aria-label="Folder path"', false)
            ->assertDontSee('Card view');
    }

    public function test_member_can_pin_only_visible_active_folders_and_returns_to_a_safe_location(): void
    {
        $member = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
        ]);
        FolderProvisioner::ensureAll($member);
        $foreignRoot = Folder::query()->whereNull('parent_id')->where('committee_key', 'chear')->firstOrFail();

        $this->actingAs($member)
            ->post(route('member.folders.pin', $foreignRoot), ['return_folder' => $foreignRoot->id])
            ->assertNotFound();

        $this->assertDatabaseMissing('user_pinned_folders', [
            'user_id' => $member->id,
            'folder_id' => $foreignRoot->id,
        ]);

        $activeRoot = Folder::query()->whereNull('parent_id')->where('committee_key', 'cfim')->firstOrFail();
        $child = FolderService::create($member, $activeRoot, 'Pin target');

        $this->post(route('member.folders.pin', $child), ['return_folder' => $foreignRoot->id])
            ->assertRedirect(route('member.documents', ['folder' => 'home']));

        $this->assertDatabaseHas('user_pinned_folders', [
            'user_id' => $member->id,
            'folder_id' => $child->id,
        ]);

        $this->delete(route('member.folders.unpin', $child), ['return_folder' => $foreignRoot->id])
            ->assertRedirect(route('member.documents', ['folder' => 'home']));
        $this->assertDatabaseMissing('user_pinned_folders', [
            'user_id' => $member->id,
            'folder_id' => $child->id,
        ]);
    }

    public function test_workspace_shell_contract_keeps_navigation_bound_to_existing_sections(): void
    {
        $shell = file_get_contents(resource_path('views/components/app-shell.blade.php'));
        $topbar = file_get_contents(resource_path('views/components/topbar.blade.php'));
        $base = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $portalNav = file_get_contents(public_path('js/portal-nav.js'));

        $this->assertStringContainsString('@if(! $workspace)', $shell);
        $this->assertStringContainsString('@if($workspace)', $shell);
        $this->assertStringContainsString('$sections ?: [[\'label\' => null, \'items\' => $links]]', file_get_contents(resource_path('views/components/sidebar-content.blade.php')));
        $this->assertStringContainsString('data-open-modal="workspaceNavModal"', $topbar);
        $this->assertStringContainsString('shellOf(parsed) !== shellOf(document)', $portalNav);
        $this->assertStringContainsString('data-uim-shell=', $base);

        $documentCard = file_get_contents(resource_path('views/documents/_card.blade.php'));
        $this->assertStringContainsString('data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="sharing"', $documentCard);
    }
}
