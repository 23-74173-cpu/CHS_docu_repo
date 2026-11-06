<?php

namespace Tests\Unit;

use App\Http\Middleware\RestoreFormContext;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class FormRecoveryTest extends TestCase
{
    private function request(array $context = []): Request
    {
        $request = Request::create('/member/documents/17', 'PUT', [
            '_uim_form_context' => json_encode(array_replace([
                'path' => '/member/documents/17', 'method' => 'PUT', 'id' => '',
                'dialog' => 'docModal-17', 'fields' => ['title', 'actor_password', 'file'],
                'discriminators' => [],
            ], $context)),
            'title' => 'Retained title', 'actor_password' => 'never-retain-proof',
            'password' => 'never-retain-password', 'file' => 'never-retain-file',
            'access_token' => 'never-retain-token', 'unknown_field' => 'not allowlisted',
        ]);
        $session = new Store('offline', new ArraySessionHandler(10));
        $session->start();
        $request->setLaravelSession($session);

        return $request;
    }

    public function test_error_redirect_retains_only_safe_values_and_record_context(): void
    {
        $request = $this->request();
        (new RestoreFormContext)->handle($request, function ($request) {
            $request->session()->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['title' => 'Invalid title'])));

            return new RedirectResponse('/member/documents');
        });
        $recovery = $request->session()->get('_uim_form_recovery');
        $this->assertSame(['title' => 'Retained title'], $recovery['values']);
        $this->assertSame('/member/documents/17', $recovery['context']['path']);
        $this->assertSame('docModal-17', $recovery['context']['dialog']);
        $this->assertStringNotContainsString('never-retain', json_encode($recovery));
    }

    public function test_wrong_record_method_and_forged_discriminators_do_not_restore(): void
    {
        foreach ([['path' => '/member/documents/18'], ['method' => 'DELETE'], ['discriminators' => ['action' => 'approve']]] as $context) {
            $request = $this->request($context);
            (new RestoreFormContext)->handle($request, function ($request) {
                $request->session()->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['title' => 'Invalid'])));

                return new RedirectResponse('/member/documents');
            });
            $this->assertNull($request->session()->get('_uim_form_recovery'));
        }
    }

    public function test_success_and_committed_pending_do_not_restore_a_failed_form(): void
    {
        foreach (['saved', 'committed_pending'] as $outcome) {
            $request = $this->request();
            (new RestoreFormContext)->handle($request, function ($request) use ($outcome) {
                $request->session()->flash('status_outcome', $outcome);
                if ($outcome === 'committed_pending') {
                    $request->session()->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['title' => 'Stale error'])));
                }

                return new RedirectResponse('/member/documents');
            });
            $this->assertNull($request->session()->get('_uim_form_recovery'));
        }
    }

    public function test_json_unknown_and_external_redirects_do_not_restore(): void
    {
        foreach ([['Accept' => 'application/json'], []] as $headers) {
            $request = $this->request();
            foreach ($headers as $name => $value) {
                $request->headers->set($name, $value);
            }
            (new RestoreFormContext)->handle($request, function ($request) {
                $request->session()->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['title' => 'Invalid'])));

                return new RedirectResponse('https://elsewhere.test/');
            });
            $this->assertNull($request->session()->get('_uim_form_recovery'));
        }
    }

    public function test_named_validation_exception_keeps_only_safe_empty_and_selection_input(): void
    {
        $request = $this->request();
        $request->request->set('notes', null);
        $request->request->set('document_ids', ['5', '8']);
        $validator = $this->createMock(Validator::class);
        $validator->method('errors')->willReturn(new MessageBag(['title' => 'Invalid title']));
        $exception = new ValidationException($validator, null, 'documentEdit');
        try {
            (new RestoreFormContext)->handle($request, function () use ($exception) {
                throw $exception;
            });
            $this->fail('Original validation exception must propagate.');
        } catch (ValidationException $caught) {
            $this->assertSame($exception, $caught);
        }
        $recovery = $request->session()->get('_uim_form_recovery');
        $this->assertSame('documentEdit', $recovery['bag']);
        $this->assertSame('', $recovery['values']['notes']);
        $this->assertSame(['5', '8'], $recovery['values']['document_ids']);
        $this->assertStringNotContainsString('never-retain', json_encode($recovery));
    }

    public function test_unknown_write_response_does_not_create_retry_or_recovery_state(): void
    {
        $request = $this->request();
        (new RestoreFormContext)->handle($request, function ($request) {
            $request->session()->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['title' => 'Outcome unknown'])));

            return new Response('Outcome unknown', 503);
        });
        $this->assertNull($request->session()->get('_uim_form_recovery'));
    }
}
