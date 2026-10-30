<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\User;
use App\Services\FolderProvisioner;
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
            ->assertSee('aria-label="UIM sections"', false)
            ->assertSee('href="'.route('member.dashboard').'"', false)
            ->assertSee('class="folder-locations"', false)
            ->assertDontSee('Card view')
            ->assertDontSee('id="appSidebar"', false)
            ->assertDontSee('id="sidebarToggle"', false)
            ->getContent();

        $this->assertStringContainsString('All folders', $documents);
        $this->assertStringContainsString('folder-workspace', $documents);
        $this->assertStringContainsString('My Tasks', $documents);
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
        $this->assertStringNotContainsString('aria-label="Document view"', $documents);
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

        $this->actingAs($member)->get(route('member.documents', ['folder' => $folder->id, 'view' => 'cards']))
            ->assertOk()
            ->assertSee('folder-workspace', false)
            ->assertSee('folder-locations', false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('Card view')
            ->assertDontSee('aria-label="Document view"', false);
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
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('Card view')
            ->assertDontSee('aria-label="Document view"', false);
    }

    public function test_workspace_shell_contract_keeps_navigation_bound_to_existing_sections(): void
    {
        $shell = file_get_contents(resource_path('views/components/app-shell.blade.php'));
        $topbar = file_get_contents(resource_path('views/components/topbar.blade.php'));
        $base = file_get_contents(resource_path('views/layouts/base.blade.php'));
        $portalNav = file_get_contents(public_path('js/portal-nav.js'));

        $this->assertStringContainsString('@if(! $workspace)', $shell);
        $this->assertStringContainsString('@if($workspace)', $shell);
        $this->assertStringContainsString('$sections ?: [[\'label\' => null, \'items\' => $links]]', $shell);
        $this->assertStringContainsString('data-open-modal="workspaceNavModal"', $topbar);
        $this->assertStringContainsString('shellOf(parsed) !== shellOf(document)', $portalNav);
        $this->assertStringContainsString('data-uim-shell=', $base);

        $documentCard = file_get_contents(resource_path('views/documents/_card.blade.php'));
        $this->assertStringContainsString('data-open-modal="docModal-{{ $doc->id }}" data-doc-open-tab="sharing"', $documentCard);
    }
}
