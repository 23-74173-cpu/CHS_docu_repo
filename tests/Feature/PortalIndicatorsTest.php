<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use App\Services\PortalIndicators;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The portal indicators (topbar share alerts, bell, sidebar pending badge) are
 * cached for a short window. These tests pin the two properties that matter:
 * a warm cache must not rescan the source tables, and a cache entry must never
 * leak across users or across a role/committee scope change.
 */
class PortalIndicatorsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PortalIndicators disables caching under the testing environment so most
     * feature tests observe live state; opt into the cached branch explicitly.
     */
    private function warmCache(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
    }

    private function member(string $committee = 'cfim', string $email = 'member@g.batstate-u.edu.ph'): User
    {
        return User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
            'email' => $email,
        ]);
    }

    private function document(User $owner): Document
    {
        return Document::create([
            'committee_key' => $owner->committee_key,
            'uploaded_by' => $owner->id,
            'title' => 'Shared report',
            'original_name' => 'report.pdf',
            'stored_path' => 'reports/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'hash' => hash('sha256', Str::uuid()->toString()),
        ]);
    }

    private function pendingRequest(User $creator, string $toCommittee): DocumentRequest
    {
        return DocumentRequest::create([
            'kind' => 'request',
            'type' => 'document_access',
            'from_committee_key' => $creator->committee_key,
            'to_committee_key' => $toCommittee,
            'created_by' => $creator->id,
            'subject' => 'Access please',
            'purpose' => 'Review',
            'status' => 'pending',
        ]);
    }

    private function unreadNotification(User $user): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\RequestReceived',
            'data' => ['title' => 'New request', 'body' => 'Body', 'url' => '/member/requests'],
            'read_at' => null,
        ]);
    }

    public function test_warm_cache_does_not_rescan_indicator_tables(): void
    {
        $this->warmCache();

        $member = $this->member('cfim');
        $share = $this->document($member);
        DocumentShare::create([
            'document_id' => $share->id,
            'committee_key' => 'cfim',
            'shared_by' => $member->id,
        ]);
        $this->pendingRequest($this->member('chear', 'chear.owner@g.batstate-u.edu.ph'), 'cfim');
        $this->unreadNotification($member);

        // Cold pass populates the cache for this member.
        app(PortalIndicators::class)->for($member);

        $this->app->forgetInstance(PortalIndicators::class);

        DB::connection()->flushQueryLog();
        DB::connection()->enableQueryLog();
        $bundle = app(PortalIndicators::class)->for($member);
        $queries = array_column(DB::connection()->getQueryLog(), 'query');
        DB::connection()->disableQueryLog();

        // The cached bundle is complete...
        $this->assertCount(1, $bundle['shareAlerts']);
        $this->assertSame(1, $bundle['bellUnreadCount']);
        $this->assertSame(1, $bundle['pendingRequests']);

        // ...and served without rescanning source lists. Share records are
        // intentionally rehydrated by their cached IDs; only the other two
        // indicator sources should be absent from the query log.
        foreach ($queries as $sql) {
            if (str_contains($sql, 'document_shares')) {
                $this->assertStringContainsString('where `id` in', $sql);
            }
            $this->assertStringNotContainsString('document_requests', $sql);
            $this->assertStringNotContainsString('notifications', $sql);
        }
    }

    public function test_share_alert_cache_miss_caches_only_ids_then_rehydrates_current_models_on_hit(): void
    {
        $this->warmCache();

        $member = $this->member('cfim');
        $document = $this->document($member);
        $share = DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'cfim',
            'shared_by' => $member->id,
        ]);
        $cacheKey = 'ui.share-alerts.'.$member->id.'.'.substr(sha1('member|cfim'), 0, 12);

        $first = app(PortalIndicators::class)->for($member)['shareAlerts'];
        $cachedIds = Cache::get($cacheKey);

        $this->assertCount(1, $first);
        $this->assertInstanceOf(DocumentShare::class, $first->first());
        $this->assertSame([$share->id], $cachedIds);
        $this->assertSame('array', get_debug_type($cachedIds));

        $this->app->forgetInstance(PortalIndicators::class);
        DB::connection()->flushQueryLog();
        DB::connection()->enableQueryLog();
        $second = app(PortalIndicators::class)->for($member)['shareAlerts'];
        $queries = array_column(DB::connection()->getQueryLog(), 'query');
        DB::connection()->disableQueryLog();

        $this->assertCount(1, $second);
        $this->assertInstanceOf(DocumentShare::class, $second->first());
        $this->assertSame($share->id, $second->first()->id);
        $this->assertNotSame($first->first(), $second->first());
        $this->assertTrue(collect($queries)->contains(fn (string $sql): bool => str_contains($sql, 'document_shares')));
    }

    public function test_legacy_incomplete_share_cache_payload_is_evicted_and_recomputed(): void
    {
        $this->warmCache();

        $member = $this->member('cfim');
        $document = $this->document($member);
        $share = DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'cfim',
            'shared_by' => $member->id,
        ]);
        $cacheKey = 'ui.share-alerts.'.$member->id.'.'.substr(sha1('member|cfim'), 0, 12);
        Cache::put($cacheKey, [new \__PHP_Incomplete_Class], now()->addMinute());

        $alerts = app(PortalIndicators::class)->for($member)['shareAlerts'];

        $this->assertCount(1, $alerts);
        $this->assertSame($share->id, $alerts->first()->id);
        $this->assertSame([$share->id], Cache::get($cacheKey));
    }

    public function test_unexpected_share_cache_value_is_evicted_and_recomputed(): void
    {
        $this->warmCache();

        $member = $this->member('cfim');
        $document = $this->document($member);
        $share = DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'cfim',
            'shared_by' => $member->id,
        ]);
        $cacheKey = 'ui.share-alerts.'.$member->id.'.'.substr(sha1('member|cfim'), 0, 12);
        Cache::put($cacheKey, 'not-a-list-of-share-ids', now()->addMinute());

        $alerts = app(PortalIndicators::class)->for($member)['shareAlerts'];

        $this->assertCount(1, $alerts);
        $this->assertSame($share->id, $alerts->first()->id);
        $this->assertSame([$share->id], Cache::get($cacheKey));
    }

    public function test_pending_badge_refreshes_after_the_cache_ttl(): void
    {
        $this->warmCache();

        $member = $this->member('cfim');
        $other = $this->member('chear', 'chear.owner@g.batstate-u.edu.ph');
        $this->pendingRequest($other, 'cfim');

        $this->app->forgetInstance(PortalIndicators::class);
        $this->assertSame(1, app(PortalIndicators::class)->for($member)['pendingRequests']);

        // A second pending request is intentionally not visible within the TTL
        // (the accepted short-TTL freshness model).
        $this->pendingRequest($other, 'cfim');
        $this->app->forgetInstance(PortalIndicators::class);
        $this->assertSame(1, app(PortalIndicators::class)->for($member)['pendingRequests']);

        // Once the window lapses the badge catches up.
        Cache::flush();
        $this->app->forgetInstance(PortalIndicators::class);
        $this->assertSame(2, app(PortalIndicators::class)->for($member)['pendingRequests']);
    }

    public function test_scope_change_recomputes_instead_of_serving_another_committees_data(): void
    {
        $this->warmCache();

        $member = $this->member('cfim');
        $other = $this->member('chear', 'chear.owner@g.batstate-u.edu.ph');

        $this->pendingRequest($other, 'cfim'); // 1 for cfim
        $this->pendingRequest($other, 'cads'); // 1 for cads
        $this->pendingRequest($other, 'cads'); // 2 for cads

        $this->app->forgetInstance(PortalIndicators::class);
        $this->assertSame(1, app(PortalIndicators::class)->for($member)['pendingRequests']);

        // Move the member to another committee: the key fingerprint changes, so
        // the cached cfim count can never be served for cads.
        $member->committee_key = 'cads';
        $member->save();

        $this->app->forgetInstance(PortalIndicators::class);
        $this->assertSame(2, app(PortalIndicators::class)->for($member)['pendingRequests']);
    }

    public function test_indicators_are_isolated_per_user(): void
    {
        $this->warmCache();

        $first = $this->member('cfim', 'first@g.batstate-u.edu.ph');
        $second = $this->member('cfim', 'second@g.batstate-u.edu.ph');
        $this->unreadNotification($first);

        $service = app(PortalIndicators::class);

        $this->assertSame(1, $service->for($first)['bellUnreadCount']);
        $this->assertCount(1, $service->for($first)['bellNotifications']);

        $this->assertSame(0, $service->for($second)['bellUnreadCount']);
        $this->assertCount(0, $service->for($second)['bellNotifications']);
    }

    public function test_guest_bundle_is_empty(): void
    {
        $bundle = app(PortalIndicators::class)->for(null);

        $this->assertCount(0, $bundle['shareAlerts']);
        $this->assertCount(0, $bundle['bellNotifications']);
        $this->assertSame(0, $bundle['bellUnreadCount']);
        $this->assertSame(0, $bundle['pendingRequests']);
    }
}
