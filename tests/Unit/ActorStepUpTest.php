<?php

namespace Tests\Unit;

use App\Http\Middleware\CaptureActorPassword;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\ActorStepUp;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class ActorStepUpTest extends TestCase
{
    private string $directory;

    private Repository $cache;

    private BcryptHasher $hasher;

    private mixed $previous;

    protected function setUp(): void
    {
        $this->previous = Facade::getFacadeApplication();
        $container = new Container;
        $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en'), $container));
        Facade::setFacadeApplication($container);
        Facade::clearResolvedInstances();
        $this->directory = '/tmp/opencode/actor-step-up-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
        $this->cache = new Repository(new FileStore(new Filesystem, $this->directory));
        $this->hasher = new BcryptHasher(['rounds' => 4]);
        $this->assertTrue(class_exists(ActorStepUp::class), 'Actor verifier is not implemented.');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previous);
    }

    private function request(mixed $password = ' synthetic actor password ', ?string $hash = null, int $id = 101): Request
    {
        $actor = new User;
        $actor->setRawAttributes(['id' => $id, 'password' => $hash ?? $this->hasher->make(' synthetic actor password '), 'google_id' => 'synthetic-subject']);
        $request = Request::create('/protected', 'POST', ['actor_password' => $password], server: ['REMOTE_ADDR' => '192.0.2.10']);
        $request->setUserResolver(fn () => $actor);

        return $request;
    }

    public function test_valid_current_actor_is_verified_and_password_is_removed(): void
    {
        $request = $this->request();
        (new ActorStepUp($this->hasher, $this->cache))->verify($request);
        $this->assertFalse($request->request->has('actor_password'));
        $this->assertFalse($request->hasSession());
    }

    public function test_whitespace_is_not_trimmed_and_target_password_is_not_actor_proof(): void
    {
        $request = $this->request('synthetic actor password');
        $this->expectException(ValidationException::class);
        (new ActorStepUp($this->hasher, $this->cache))->verify($request);
    }

    public function test_missing_wrong_array_and_empty_proofs_fail_without_retention(): void
    {
        foreach ([null, '', ['not' => 'a password'], 'wrong'] as $password) {
            $request = $this->request($password);
            try {
                (new ActorStepUp($this->hasher, $this->cache))->verify($request);
                $this->fail('Invalid proof accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('actor_password', $exception->errors());
                $this->assertFalse($request->request->has('actor_password'));
            }
        }
    }

    public function test_google_only_and_unusable_hashes_fail_closed(): void
    {
        foreach (['', 'not-a-supported-hash'] as $hash) {
            $this->expectRejection($this->request(hash: $hash));
        }
        $request = $this->request();
        $request->user()->setRawAttributes(['id' => 101, 'password' => null, 'google_id' => 'synthetic-subject']);
        $this->expectRejection($request);
    }

    private function expectRejection(Request $request): void
    {
        try {
            (new ActorStepUp($this->hasher, $this->cache))->verify($request);
            $this->fail('Unavailable proof accepted.');
        } catch (ValidationException) {
            $this->assertFalse($request->request->has('actor_password'));
        }
    }

    public function test_replayed_request_has_no_reusable_success_and_must_verify_again(): void
    {
        $request = $this->request();
        $verifier = new ActorStepUp($this->hasher, $this->cache);
        $verifier->verify($request);
        $this->expectException(ValidationException::class);
        $verifier->verify($request);
    }

    public function test_query_password_is_not_accepted_as_body_proof(): void
    {
        $request = $this->request(null);
        $request->query->set('actor_password', ' synthetic actor password ');
        $this->expectRejection($request);
        $this->assertFalse($request->query->has('actor_password'));
    }

    public function test_shared_actor_failure_limit_survives_success_and_route_changes(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->expectRejection($this->request('wrong'));
        }
        (new ActorStepUp($this->hasher, $this->cache))->verify($this->request());
        $this->expectRejection($this->request('wrong'));
        $this->expectException(ThrottleRequestsException::class);
        (new ActorStepUp($this->hasher, $this->cache))->verify($this->request());
    }

    public function test_in_memory_limiter_fails_closed(): void
    {
        $this->expectException(ServiceUnavailableHttpException::class);
        (new ActorStepUp($this->hasher, new Repository(new ArrayStore)))->verify($this->request());
    }

    public function test_shared_ip_limit_applies_across_different_actors(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->expectRejection($this->request('wrong', id: $i));
        }
        $this->expectException(ThrottleRequestsException::class);
        (new ActorStepUp($this->hasher, $this->cache))->verify($this->request(id: 999));
    }

    public function test_cache_contains_neither_submitted_password_nor_hash(): void
    {
        $this->expectRejection($this->request('synthetic wrong proof'));
        foreach ((new Filesystem)->allFiles($this->directory) as $file) {
            $this->assertStringNotContainsString('synthetic wrong proof', $file->getContents());
            $this->assertStringNotContainsString('$2y$', $file->getContents());
        }
    }

    public function test_valid_password_does_not_change_member_management_authorization(): void
    {
        $request = $this->request();
        $request->user()->setRawAttributes($request->user()->getAttributes() + ['role' => 'member']);
        (new ActorStepUp($this->hasher, $this->cache))->verify($request);
        $this->assertFalse((new UserPolicy)->manageMembers($request->user()));
    }

    public function test_password_is_hidden_before_business_validation_and_capture_is_one_use(): void
    {
        $this->assertTrue(class_exists(CaptureActorPassword::class), 'Early secret capture is missing.');
        $request = $this->request();
        (new CaptureActorPassword)->handle($request, function (Request $incoming) {
            $incoming = FormRequest::createFrom($incoming);
            $this->assertFalse($incoming->request->has('actor_password'));
            (new ActorStepUp($this->hasher, $this->cache))->verify($incoming);
            $this->expectRejection($incoming);

            return new Response;
        });
        $this->assertFalse($request->attributes->has(CaptureActorPassword::ATTRIBUTE));
    }

    public function test_early_capture_is_cleared_when_business_validation_throws(): void
    {
        $this->assertTrue(class_exists(CaptureActorPassword::class));
        $request = $this->request();
        try {
            (new CaptureActorPassword)->handle($request, function () {
                throw new \RuntimeException('Synthetic business failure');
            });
        } catch (\RuntimeException) {
            $this->assertFalse($request->request->has('actor_password'));
            $this->assertFalse($request->attributes->has(CaptureActorPassword::ATTRIBUTE));
        }
    }
}
