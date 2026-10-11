<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $committee = 'cfim'): User
    {
        $user = new User;
        $user->name = 'Dana '.$committee;
        $user->email = 'dana.'.$committee.'@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->save();

        return $user;
    }

    public function test_poisoned_bell_cache_falls_back_to_empty_notifications(): void
    {
        // Exercise the cached (non-testing) branch of the topbar composer.
        $this->app->detectEnvironment(fn () => 'local');

        $member = $this->member('cfim');

        // A stale cache entry whose class is missing at read time
        // unserializes into __PHP_Incomplete_Class — the exact object
        // that used to 500 every portal page at $bellItems->count().
        $missing = 'Missing\\BellCollection_Test';
        $poison = unserialize('O:'.strlen($missing).':"'.$missing.'":0:{}');
        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $poison);
        Cache::put('ui.unread-items.'.$member->id, $poison, 60);

        $this->actingAs($member)->get('/member/documents')
            ->assertOk()
            ->assertSee("You're all caught up", false);

        // The poisoned key is forgotten so the next request rebuilds it.
        $this->assertFalse(Cache::has('ui.unread-items.'.$member->id));
    }
}
