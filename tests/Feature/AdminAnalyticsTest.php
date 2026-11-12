<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\GuestRequest;
use App\Models\User;
use App\Services\DashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Ari Admin',
            'email' => 'ari-analytics@g.batstate-u.edu.ph',
            'password' => 'admin-pass-1',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function executive(string $suffix = ''): User
    {
        return User::create([
            'name' => 'Executive'.$suffix,
            'email' => 'executive'.$suffix.'@g.batstate-u.edu.ph',
            'password' => 'executive-pass-1',
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);
    }

    private function member(string $committee, string $suffix = ''): User
    {
        return User::create([
            'name' => 'Member '.$committee.$suffix,
            'email' => 'analytics.'.$committee.$suffix.'@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
        ]);
    }

    private function committeeRequest(User $creator, string $committee, string $key, string $status): CommitteeRequest
    {
        return CommitteeRequest::create([
            'committee_key' => $committee,
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => $key,
            'created_by' => $creator->id,
            'subject' => $key,
            'payload' => [],
            'status' => $status,
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDay(),
        ]);
    }

    /** @return array<int, string> */
    private function analyticsPanelHeadings(string $html, string $panelId): array
    {
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $panel = $xpath->query('//*[@id="'.$panelId.'"]')->item(0);

        $this->assertNotNull($panel, 'Expected Analytics panel '.$panelId.' to exist.');

        $headings = $xpath->query('.//h2', $panel);

        return array_map(static fn (\DOMNode $heading): string => trim($heading->textContent), iterator_to_array($headings));
    }

    public function test_admin_dashboard_and_analytics_use_real_operational_metrics(): void
    {
        $admin = $this->admin();
        $cfim = $this->member('cfim');
        $chear = $this->member('chear');
        Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $cfim->id,
            'title' => 'CFIM report',
            'original_name' => 'report.pdf',
            'stored_path' => 'report.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'hash' => str_repeat('a', 64),
        ]);
        $this->committeeRequest($cfim, 'cfim', 'CFIM pending', CommitteeRequest::STATUS_PENDING);
        $approved = $this->committeeRequest($chear, 'chear', 'CHEAR completed', CommitteeRequest::STATUS_APPROVED);
        $approved->update([
            'decided_at' => now()->subDay(),
            'completed_at' => now()->subHours(2),
        ]);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Needs your action', false)
            ->assertSee('Pending committee requests', false)
            ->assertSee('Committee workload', false)
            ->assertSee('data-workload-view-panel="bars"', false)
            ->assertDontSee('data-workload-view-button', false)
            ->assertDontSee('data-workload-view-panel="table"', false)
            ->assertDontSee('data-workload-all-toggle', false)
            ->assertDontSee('data-workload-filter', false)
            ->assertSee('data-workload-menu', false)
            ->assertSee('data-topbar-control', false)
            ->assertSee('All committees in your dashboard scope are shown', false)
            ->assertSee('Selected period:', false)
            ->assertDontSee('View as table', false)
            ->assertDontSee('<summary>Show all committees</summary>', false)
            ->assertDontSee('No pending document requests.', false)
            ->assertSee('aria-label="Analytics"', false)
            ->assertDontSee('kicker="Shortcuts"', false)
            ->assertDontSee('Site content</a>', false)
            ->assertSee('1', false);

        $analytics = $this->get('/admin/analytics?range=30&committee=cfim');
        $analytics
            ->assertOk()
            ->assertSee('Analytics', false)
            ->assertSee('Overview', false)
            ->assertSee('Requests', false)
            ->assertSee('Documents', false)
            ->assertSee('Guest &amp; CADS', false)
            ->assertSee('Access', false)
            ->assertSee('Selected period', false)
            ->assertSee('Counts cover requests created in the selected period, using their current status.', false)
            ->assertSee('Completed (requests created in this period)', false)
            ->assertSee('Overdue (current status)', false)
            ->assertSee('Awaiting completion (current status)', false)
            ->assertDontSee('Completed in period', false)
            ->assertDontSee('unpublished CMS sections', false)
            ->assertDontSee('CFIM pending', false)
            ->assertSee('1', false);

        $this->assertSame(
            ['Performance at a glance', 'Requests submitted by month', 'Monthly uploads'],
            $this->analyticsPanelHeadings($analytics->getContent(), 'analytics-panel-overview'),
        );
    }

    public function test_admin_dashboard_workload_filters_by_submitted_date_range(): void
    {
        $this->travelTo(Carbon::parse('2026-11-03 12:00:00'));
        $admin = $this->admin();
        $inside = $this->committeeRequest($this->member('cfim', '-inside-range'), 'cfim', 'Inside dashboard date range', CommitteeRequest::STATUS_PENDING);
        $outside = $this->committeeRequest($this->member('cfim', '-outside-range'), 'cfim', 'Outside dashboard date range', CommitteeRequest::STATUS_PENDING);
        $inside->update(['created_at' => '2026-11-02 12:00:00']);
        $outside->update(['created_at' => '2026-10-01 12:00:00']);

        $this->actingAs($admin)->get('/admin/dashboard?from=2026-11-01&to=2026-11-03')
            ->assertOk()
            ->assertSee('id="dashboard-from" type="date" name="from" value="2026-11-01"', false)
            ->assertSee('id="dashboard-to" type="date" name="to" value="2026-11-03"', false)
            ->assertSee('data-workload-open="true"', false)
            ->assertSee('Requests submitted in the selected period', false);

        $this->actingAs($admin)->get('/admin/dashboard?from=2026-11-04&to=2026-11-03')
            ->assertSessionHasErrors('from');
        $this->travelBack();
    }

    public function test_analytics_chart_and_block_headings_render_exactly_once(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/analytics');
        $response->assertOk();

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $headings = $xpath->query('//*[@id="analytics-panels"]//h2');
        $counts = [];
        foreach ($headings as $heading) {
            $text = trim($heading->textContent);
            $counts[$text] = ($counts[$text] ?? 0) + 1;
        }

        foreach ([
            'Performance at a glance',
            'Requests submitted by month',
            'Monthly uploads',
            'Request status distribution',
            'Workload by committee',
            'Documents by committee',
            'Document types',
            'Guest and CADS requests',
            'Guest queue by status',
            'Document access outcomes',
            'Document access requests by month',
        ] as $heading) {
            $this->assertSame(1, $counts[$heading] ?? 0, $heading.' should appear once across Analytics panels.');
        }
    }

    public function test_analytics_tabs_keep_blocks_in_their_assigned_panels(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/analytics');
        $response->assertOk();

        foreach ([
            'analytics-panel-overview' => ['Performance at a glance', 'Requests submitted by month', 'Monthly uploads'],
            'analytics-panel-requests' => ['Request status distribution', 'Workload by committee'],
            'analytics-panel-documents' => ['Documents by committee', 'Document types'],
            'analytics-panel-guest-cads' => ['Guest and CADS requests', 'Guest queue by status'],
            'analytics-panel-access' => ['Document access outcomes', 'Document access requests by month'],
        ] as $panelId => $expectedHeadings) {
            $this->assertSame($expectedHeadings, $this->analyticsPanelHeadings($response->getContent(), $panelId));
        }
    }

    public function test_unknown_analytics_tab_falls_back_to_overview(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/analytics?tab=unknown');
        $response->assertOk();

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $overviewTab = $xpath->query('//*[@id="analytics-tab-overview"]')->item(0);
        $overviewPanel = $xpath->query('//*[@id="analytics-panel-overview"]')->item(0);
        $requestsPanel = $xpath->query('//*[@id="analytics-panel-requests"]')->item(0);

        $this->assertNotNull($overviewTab);
        $this->assertNotNull($overviewPanel);
        $this->assertNotNull($requestsPanel);
        $this->assertSame('true', $overviewTab->getAttribute('aria-selected'));
        $this->assertFalse($overviewPanel->hasAttribute('hidden'));
        $this->assertTrue($requestsPanel->hasAttribute('hidden'));
    }

    public function test_analytics_filter_form_and_presets_preserve_selected_tab(): void
    {
        $this->travelTo(Carbon::parse('2026-11-03 12:00:00'));

        $response = $this->actingAs($this->admin())->get('/admin/analytics?tab=documents&from=2026-10-01&to=2026-10-07&committee=cfim');
        $response->assertOk()->assertSee('name="tab" value="documents"', false);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $form = $xpath->query('//*[@id="analytics-filters"]//form')->item(0);
        $presets = $xpath->query('//nav[@aria-label="Date range presets"]/a');

        $this->assertNotNull($form);
        $this->assertSame('GET', strtoupper($form->getAttribute('method')));
        $this->assertSame(route('admin.analytics'), $form->getAttribute('action'));
        $this->assertSame('documents', $xpath->evaluate('string(.//input[@type="hidden" and @name="tab"]/@value)', $form));
        $this->assertSame('true', $xpath->evaluate('string(//*[@id="analytics-tab-documents"]/@aria-selected)'));
        $this->assertSame(0, $xpath->query('//*[@id="analytics-panel-documents"]/@hidden')->length);

        $this->assertSame(3, $presets->length);
        $presetStarts = ['2026-10-28', '2026-10-05', '2026-08-06'];
        foreach ($presets as $index => $preset) {
            parse_str((string) parse_url($preset->getAttribute('href'), PHP_URL_QUERY), $presetQuery);
            $this->assertSame('documents', $presetQuery['tab'] ?? null);
            $this->assertSame('cfim', $presetQuery['committee'] ?? null);
            $this->assertSame($presetStarts[$index], $presetQuery['from'] ?? null);
            $this->assertSame('2026-11-03', $presetQuery['to'] ?? null);
        }

        $this->get(route('admin.analytics', ['tab' => 'documents']))
            ->assertOk()
            ->assertViewHas('committeeKey', fn ($committeeKey): bool => $committeeKey === null)
            ->assertSee('name="tab" value="documents"', false)
            ->assertSee('id="analytics-from" type="date" name="from" value="2026-10-05"', false)
            ->assertSee('id="analytics-to" type="date" name="to" value="2026-11-03"', false);

        $this->travelBack();
    }

    public function test_analytics_renders_for_each_admin_variant_and_selected_filters(): void
    {
        $adviser = User::create([
            'name' => 'Adviser Analytics',
            'email' => 'adviser-analytics@g.batstate-u.edu.ph',
            'password' => 'adviser-pass-1',
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);
        $legacyAdmin = $this->admin();
        $executive = $this->executive('-analytics-page');

        foreach ([$adviser, $legacyAdmin, $executive] as $admin) {
            $this->actingAs($admin)
                ->get('/admin/analytics')
                ->assertOk()
                ->assertSee('Performance at a glance', false);
        }

        $this->actingAs($adviser)
            ->get('/admin/analytics?from='.now()->subDays(29)->toDateString().'&to='.now()->toDateString().'&committee=cfim')
            ->assertOk()
            ->assertSee('Performance at a glance', false);
    }

    public function test_dashboard_workload_shows_current_states_for_selected_submission_period(): void
    {
        $admin = $this->admin();
        $creator = $this->member('cfim', '-dashboard-live');
        $oldPending = $this->committeeRequest($creator, 'cfim', 'Old pending work', CommitteeRequest::STATUS_PENDING);
        $oldPending->update(['created_at' => now()->subDays(45), 'due_at' => now()->addDays(2)]);
        $overdue = $this->committeeRequest($creator, 'cfim', 'Overdue work', CommitteeRequest::STATUS_PENDING);
        $overdue->update(['assigned_to' => $creator->id, 'due_at' => now()->subDay()]);
        $awaiting = $this->committeeRequest($creator, 'cfim', 'Awaiting completion', CommitteeRequest::STATUS_APPROVED);
        $awaiting->update(['decided_at' => now()->subDays(2)]);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('data-workload-row="CFIM"', false)
            ->assertSee('data-workload-state="pending"', false)
            ->assertSee('data-workload-state="overdue"', false)
            ->assertSee('data-workload-state="assigned"', false)
            ->assertSee('data-workload-state="awaiting_completion"', false)
            ->assertSee('Requests submitted in the selected period', false)
            ->assertSee('data-workload-value="1"', false)
            ->assertDontSee('Completed</th>', false);
    }

    public function test_admin_analytics_rejects_directory_only_committee_filters(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/analytics?committee=directory-01')
            ->assertRedirect()
            ->assertSessionHasErrors('committee');
    }

    public function test_member_cannot_access_admin_analytics(): void
    {
        $member = $this->member('cfim', '-unauthorized');

        $this->actingAs($member)
            ->get('/admin/analytics')
            ->assertForbidden();
    }

    public function test_executive_dashboard_only_surfaces_assigned_request_details(): void
    {
        $executive = $this->executive();
        $creator = $this->member('cfim', '-executive-scope');
        $assigned = $this->committeeRequest($creator, 'cfim', 'Assigned executive request', CommitteeRequest::STATUS_PENDING);
        $assigned->update(['assigned_to' => $executive->id]);
        $this->committeeRequest($creator, 'chear', 'Unassigned executive request', CommitteeRequest::STATUS_PENDING);

        $this->actingAs($executive)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Assigned executive request', false)
            ->assertDontSee('Unassigned executive request', false)
            ->assertSee('Assigned to you', false)
            ->assertDontSee('Release desk', false);
    }

    public function test_executive_cannot_view_unassigned_request_details(): void
    {
        $executive = $this->executive('-policy');
        $creator = $this->member('cfim', '-policy');
        $request = $this->committeeRequest($creator, 'cfim', 'Private executive request', CommitteeRequest::STATUS_PENDING);

        $this->actingAs($executive)
            ->get('/admin/committee-requests')
            ->assertOk()
            ->assertDontSee('Private executive request', false);

        $this->actingAs($executive)
            ->post('/admin/committee-requests/'.$request->id.'/decide', [
                'status' => CommitteeRequest::STATUS_APPROVED,
            ])
            ->assertForbidden();
    }

    public function test_assigned_executive_cannot_read_secretariat_remarks_in_page_or_fragment(): void
    {
        $executive = $this->executive('-remarks');
        $creator = $this->member('cfim', '-remarks');
        $request = $this->committeeRequest($creator, 'cads', 'Executive review', CommitteeRequest::STATUS_PENDING);
        $request->update(['assigned_to' => $executive->id, 'secretariat_remarks' => 'Private secretariat note']);

        $this->actingAs($executive)->get('/admin/committee-requests')
            ->assertOk()->assertSee('Executive review')->assertDontSee('Private secretariat note');
        $this->withHeader('X-UIM-Fragment', 'committee-request-results')->get('/admin/committee-requests')
            ->assertOk()->assertSee('Executive review')->assertDontSee('Private secretariat note');
    }

    public function test_request_metrics_keep_approval_and_completion_separate_and_respect_date_filters(): void
    {
        $member = $this->member('cfim', '-metrics');
        $completed = $this->committeeRequest($member, 'cfim', 'Completed in range', CommitteeRequest::STATUS_APPROVED);
        $completed->update([
            'decided_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
        ]);
        $awaiting = $this->committeeRequest($member, 'cfim', 'Awaiting completion', CommitteeRequest::STATUS_APPROVED);
        $awaiting->update(['decided_at' => now()->subDay()]);
        $old = $this->committeeRequest($member, 'cfim', 'Outside range', CommitteeRequest::STATUS_PENDING);
        $old->created_at = now()->subDays(40);
        $old->save();

        $metrics = DashboardMetrics::analytics(
            Carbon::now()->subDays(7)->startOfDay(),
            Carbon::now()->endOfDay(),
            'cfim',
        );

        $this->assertSame(2, $metrics['requestTotal']);
        $this->assertSame(1, $metrics['completedCount']);
        $this->assertSame(1, $metrics['awaitingCompletionCount']);
        $this->assertNotNull($metrics['averageDecisionSeconds']);
        $this->assertNotNull($metrics['averageCompletionSeconds']);
        $this->assertArrayNotHasKey('chear', $metrics['requestsByCommittee']->all());
    }

    public function test_request_source_split_separates_internal_and_imported_submissions(): void
    {
        $member = $this->member('cfim', '-sources');
        $this->committeeRequest($member, 'cfim', 'Internal request', CommitteeRequest::STATUS_PENDING);
        CommitteeRequest::factory()->create([
            'committee_key' => 'cfim',
            'created_by' => null,
            'subject' => 'Imported request',
            'source' => CommitteeRequest::SOURCE_IMPORTED,
            'requester_name' => 'Form Respondent',
            'requester_email' => 'respondent@example.test',
            'external_form_id' => 'cfim-form',
            'external_response_id' => 'response-1',
        ]);
        $this->committeeRequest($member, 'chear', 'Other committee request', CommitteeRequest::STATUS_PENDING);

        $metrics = DashboardMetrics::analytics(
            Carbon::now()->subDays(7)->startOfDay(),
            Carbon::now()->endOfDay(),
            'cfim',
        );

        $this->assertSame(1, (int) $metrics['requestSourceDistribution'][CommitteeRequest::SOURCE_INTERNAL]);
        $this->assertSame(1, (int) $metrics['requestSourceDistribution'][CommitteeRequest::SOURCE_IMPORTED]);
        $this->assertSame(2, $metrics['requestTotal']);

        $this->actingAs($this->admin())
            ->get('/admin/analytics?range=30&committee=cfim&tab=requests')
            ->assertOk()
            ->assertSee('internal submissions')
            ->assertSee('imported submissions');
    }

    public function test_empty_analytics_return_zero_counts_and_meaningful_duration_labels(): void
    {
        $metrics = DashboardMetrics::analytics(
            Carbon::now()->subDays(7)->startOfDay(),
            Carbon::now()->endOfDay(),
            'cads',
        );

        $this->assertSame(0, $metrics['requestTotal']);
        $this->assertSame(0, $metrics['documentTotal']);
        $this->assertNull($metrics['averageDecisionSeconds']);
        $this->assertSame('Not enough data', DashboardMetrics::formatDuration($metrics['averageDecisionSeconds']));
    }

    public function test_soft_deleted_documents_are_excluded_from_totals_but_recorded_activity_remains_auditable(): void
    {
        $member = $this->member('cfim', '-deleted');
        $document = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $member->id,
            'title' => 'Archived report',
            'original_name' => 'archived.pdf',
            'stored_path' => 'archived.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'hash' => str_repeat('b', 64),
        ]);
        DocumentActivity::create([
            'document_id' => $document->id,
            'user_id' => $member->id,
            'action' => DocumentActivity::DELETED,
        ]);
        $document->delete();

        $metrics = DashboardMetrics::analytics(
            Carbon::now()->subDays(7)->startOfDay(),
            Carbon::now()->endOfDay(),
            'cfim',
        );

        $this->assertSame(0, $metrics['documentTotal']);
        $this->assertSame(1, $metrics['documentActivityCount']);
    }

    public function test_analytics_rejects_reversed_and_excessively_wide_date_ranges(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/analytics?from=2026-01-02&to=2026-01-01')
            ->assertRedirect()
            ->assertSessionHasErrors('from');

        $this->actingAs($admin)
            ->get('/admin/analytics?from=2024-01-01&to=2026-01-01')
            ->assertRedirect()
            ->assertSessionHasErrors('to');
    }

    public function test_analytics_filters_are_visible_and_auto_apply_with_period_presets(): void
    {
        $expectedFrom = now()->subDays(29)->toDateString();
        $expectedTo = now()->toDateString();

        $this->actingAs($this->admin())
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('role="search"', false)
            ->assertSee('analytics-filter-form', false)
            ->assertSee('data-topbar-control', false)
            ->assertSee('id="analytics-from"', false)
            ->assertSee('id="analytics-committee"', false)
            ->assertSee('href="'.route('admin.analytics').'">Reset</a>', false)
            ->assertDontSee('Apply filters', false)
            ->assertSee('Last 7 days', false)
            ->assertSee('Last 30 days', false)
            ->assertSee('Last 90 days', false)
            ->assertSee('id="analytics-from" type="date" name="from" value="'.$expectedFrom.'"', false)
            ->assertSee('id="analytics-to" type="date" name="to" value="'.$expectedTo.'"', false)
            ->assertSee('Selected period:', false)
            ->assertSee('data-filter-toggle', false)
            ->assertDontSee('filter-bar', false);
    }

    public function test_expiring_shares_counts_only_shares_expiring_in_the_next_thirty_days(): void
    {
        $member = $this->member('cfim', '-expiry');
        $document = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $member->id,
            'title' => 'Shared report',
            'original_name' => 'shared.pdf',
            'stored_path' => 'shared.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'hash' => str_repeat('c', 64),
        ]);
        DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'cads',
            'shared_by' => $member->id,
            'expires_at' => now()->subDays(5),
        ]);
        $later = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $member->id,
            'title' => 'Later report',
            'original_name' => 'later.pdf',
            'stored_path' => 'later.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'hash' => str_repeat('d', 64),
        ]);
        DocumentShare::create([
            'document_id' => $later->id,
            'committee_key' => 'chear',
            'shared_by' => $member->id,
            'expires_at' => now()->addDays(45),
        ]);

        $range = fn (): array => DashboardMetrics::admin(
            Carbon::now()->subDays(30)->startOfDay(),
            Carbon::now()->endOfDay(),
            'cfim',
        );

        // Lapsed and far-future shares are never "expiring within 30 days".
        // (The previous past-range window counted the lapsed share here.)
        $this->assertSame(0, $range()['expiringShares']);

        DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'chear',
            'shared_by' => $member->id,
            'expires_at' => now()->addDays(10),
        ]);

        $this->assertSame(1, $range()['expiringShares']);

        $this->actingAs($this->admin())
            ->get('/admin/analytics?from=2020-01-01&to=2020-01-30')
            ->assertOk()
            ->assertSee('Shares expiring in the next 30 days (not affected by the selected dates)', false);
    }

    public function test_guest_analytics_counts_each_state_and_respects_committee_scope(): void
    {
        $window = fn (?string $committee = null): array => DashboardMetrics::admin(
            Carbon::now()->subDays(30)->startOfDay(),
            Carbon::now()->endOfDay(),
            $committee,
        )['guest'];

        // CADS: one pending review, one rejected, one approved with tracking assigned.
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'status' => GuestRequest::PENDING_REVIEW,
            'submitted_at' => now()->subDays(2),
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'status' => GuestRequest::REJECTED,
            'submitted_at' => now()->subDay(),
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'status' => GuestRequest::APPROVED,
            'tracking_number' => 'CADS-2026-0001',
            'submitted_at' => now()->subDay(),
        ]);

        // CFIM: one approved awaiting receipt, one approved fulfilled, one pending approval.
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'status' => GuestRequest::APPROVED,
            'delivered_at' => now()->subDay(),
            'ack_sent_at' => now()->subDay(),
            'submitted_at' => now()->subDays(2),
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'status' => GuestRequest::APPROVED,
            'delivered_at' => now()->subDays(2),
            'fulfilled_at' => now()->subDay(),
            'ack_sent_at' => now()->subDays(2),
            'submitted_at' => now()->subDays(3),
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'status' => GuestRequest::PENDING_APPROVAL,
            'submitted_at' => now()->subDays(2),
        ]);

        // Outside the window: must never be counted.
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'status' => GuestRequest::APPROVED,
            'delivered_at' => now()->subDays(90),
            'submitted_at' => now()->subDays(90),
        ]);

        $all = $window();
        $this->assertSame(6, $all['total']);
        $this->assertSame(2, $all['delivered']);
        $this->assertSame(1, $all['fulfilled']);
        $this->assertSame(1, $all['awaitingReceipt']);
        $this->assertSame(1, $all['trackingAssigned']);
        $this->assertSame(1, $all['rejected']);
        $this->assertSame(50.0, $all['receiptRate']);
        $this->assertSame(['cads' => 3, 'cfim' => 3], array_map('intval', $all['byCommittee']->all()));
        $this->assertSame(
            2,
            (int) $all['byStatus'][GuestRequest::PENDING_REVIEW] + (int) $all['byStatus'][GuestRequest::PENDING_APPROVAL],
        );

        // A committee filter narrows every figure and hides other committees entirely.
        $cads = $window('cads');
        $this->assertSame(3, $cads['total']);
        $this->assertSame(0, $cads['delivered']);
        $this->assertSame(0, $cads['fulfilled']);
        $this->assertSame(1, $cads['trackingAssigned']);
        $this->assertSame(1, $cads['rejected']);
        $this->assertNull($cads['receiptRate']);
        $this->assertSame(['cads' => 3], array_map('intval', $cads['byCommittee']->all()));

        $cfim = $window('cfim');
        $this->assertSame(3, $cfim['total']);
        $this->assertSame(2, $cfim['delivered']);
        $this->assertSame(1, $cfim['fulfilled']);
        $this->assertSame(1, $cfim['awaitingReceipt']);
        $this->assertSame(0, $cfim['trackingAssigned']);
        $this->assertSame(50.0, $cfim['receiptRate']);
    }

    public function test_analytics_guest_section_renders_counts_without_requester_identity(): void
    {
        $admin = $this->admin();
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'status' => GuestRequest::APPROVED,
            'tracking_number' => 'CADS-2026-0042',
            'delivered_at' => now()->subDay(),
            'fulfilled_at' => now(),
            'ack_sent_at' => now()->subDay(),
            'requester_name' => 'Testy Requester',
            'requester_email' => 'testy.requester@example.test',
            'reference' => 'UIM-SECRET0001',
            'submitted_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->get('/admin/analytics?range=30&tab=guest-cads')
            ->assertOk()
            ->assertSee('Guest and CADS requests', false)
            ->assertSee('Confirmed fulfilled', false)
            ->assertSee('receipt confirmation rate', false)
            ->assertDontSee('Testy Requester', false)
            ->assertDontSee('testy.requester@example.test', false)
            ->assertDontSee('UIM-SECRET0001', false)
            ->assertDontSee('CADS-2026-0042', false);
    }

    public function test_executive_analytics_shows_guest_aggregates_without_identity(): void
    {
        $executive = $this->executive('-guest');
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'status' => GuestRequest::APPROVED,
            'delivered_at' => now()->subDay(),
            'requester_name' => 'Hidden Guest',
            'requester_email' => 'hidden.guest@example.test',
            'reference' => 'UIM-HIDDEN01',
            'submitted_at' => now()->subDay(),
        ]);

        $this->actingAs($executive)->get('/admin/analytics?range=30&tab=guest-cads')
            ->assertOk()
            ->assertSee('Guest and CADS requests', false)
            ->assertSee('no requester identity', false)
            ->assertDontSee('Hidden Guest', false)
            ->assertDontSee('hidden.guest@example.test', false)
            ->assertDontSee('UIM-HIDDEN01', false);
    }

    public function test_executive_analytics_does_not_receive_recent_activity_or_requester_details(): void
    {
        $executive = $this->executive('-analytics-privacy');
        $creator = $this->member('cfim', '-analytics-privacy');
        $request = $this->committeeRequest($creator, 'cfim', 'Private analytics activity marker', CommitteeRequest::STATUS_PENDING);
        $request->update([
            'requester_name' => 'Private analytics requester',
            'requester_email' => 'private.analytics.requester@example.test',
        ]);
        CommitteeRequestActivity::create([
            'committee_request_id' => $request->id,
            'user_id' => $creator->id,
            'action' => CommitteeRequestActivity::ACTION_SUBMITTED,
        ]);

        $this->actingAs($executive)->get('/admin/analytics?range=30')
            ->assertOk()
            ->assertViewMissing('recentActivity')
            ->assertViewMissing('pendingCommitteeRequests')
            ->assertDontSee('Private analytics requester', false)
            ->assertDontSee('private.analytics.requester@example.test', false)
            ->assertDontSee('Private analytics activity marker', false);
    }

    public function test_portal_uses_neutral_surfaces_but_sidebar_keeps_tan(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('body:has(.layout)', false);
    }
}
