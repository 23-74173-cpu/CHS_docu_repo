<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

final class RestoreFormContext
{
    // Recovery is presentation only, never proof, authorization or safe-to-retry.
    private const array FIELDS = [
        'name', 'email', 'title', 'description', 'feedback', 'revision_note',
        'archive_reason', 'note', 'notes', 'response_note', 'review_note',
        'recommendation', 'status', 'to_status', 'reason', 'body', 'resolution_notes',
        'secretariat_remarks', 'tracking_number', 'tracking_note', 'due_at',
        'approval_assignee_id', 'assigned_reviewer_id', 'assigned_to', 'folder_id', 'parent_id',
        'to_committee_key', 'committee_key', 'committees', 'users', 'document_ids',
        'expires_at', 'no_expiry', 'restricted', 'decision',
        'days', 'document_id', 'stage', 'user_id', 'document_request_id',
    ];

    private const array DISCRIMINATORS = [
        'action', 'kind', 'to_status', 'request_id', 'parent_id', 'folder_id',
        'from_folder_id', 'folder', 'copy_from', 'override',
        'decision', 'fulfillment_request_id', 'document_id', 'retry_attempt_id',
    ];

    public function handle(#[SensitiveParameter] Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $request->expectsJson() || ! $request->hasSession()) {
            return $next($request);
        }
        $request->session()->forget('_uim_form_recovery');
        $context = $this->context($request);
        try {
            $response = $next($request);
        } catch (ValidationException $exception) {
            if ($context !== null) {
                $this->flash($request, $context, $exception->errorBag);
            }
            throw $exception;
        }
        $errors = $request->session()->get('errors');
        $location = $response instanceof RedirectResponse ? $response->getTargetUrl() : null;
        $host = $location !== null ? parse_url($location, PHP_URL_HOST) : null;
        if ($context !== null && $location !== null && ($host === null || $host === $request->getHost())
            && $request->session()->get('status_outcome') !== 'committed_pending'
            && in_array('errors', $request->session()->get('_flash.new', []), true)
            && $errors instanceof ViewErrorBag) {
            foreach ($errors->getBags() as $name => $bag) {
                if ($bag->any()) {
                    $this->flash($request, $context, $name);
                    break;
                }
            }
        }

        return $response;
    }

    /** @return array<string, mixed>|null */
    private function context(Request $request): ?array
    {
        $raw = $request->input('_uim_form_context');
        if (! is_string($raw) || strlen($raw) > 4096 || ! $request->is(
            'member/documents*', 'admin/documents*', 'member/folders*', 'admin/folders*',
            'member/requests*', 'admin/requests*', 'member/committee-requests*',
            'admin/committee-requests*', 'member/guest-requests*', 'member/profile*',
        )) {
            return null;
        }
        $context = json_decode($raw, true);
        if (! is_array($context) || ($context['path'] ?? null) !== $request->getPathInfo()
            || ($context['method'] ?? null) !== $request->method()) {
            return null;
        }
        $context['tab'] ??= '';
        foreach (['id', 'dialog', 'tab'] as $key) {
            if (! is_string($context[$key] ?? null) || ! preg_match('/\A[A-Za-z0-9_:.-]{0,160}\z/', $context[$key])) {
                return null;
            }
        }
        $fields = $context['fields'] ?? null;
        $discriminators = $context['discriminators'] ?? null;
        if (! is_array($fields) || count($fields) > 80 || ! is_array($discriminators)) {
            return null;
        }
        foreach ($fields as $field) {
            if (! is_string($field) || ! preg_match('/\A[a-zA-Z0-9_\[\]-]{1,100}\z/', $field)) {
                return null;
            }
        }
        foreach ($discriminators as $key => $value) {
            $submitted = $request->input($key);
            if (! in_array($key, self::DISCRIMINATORS, true) || ! is_string($value)
                || strlen($value) > 120 || (! is_string($submitted) && $submitted !== null)
                || ($submitted ?? '') !== $value) {
                return null;
            }
        }

        return array_intersect_key($context, array_flip(['path', 'method', 'id', 'dialog', 'tab', 'fields', 'discriminators']));
    }

    /** @param array<string, mixed> $context */
    private function flash(Request $request, array $context, string $bag): void
    {
        $values = [];
        foreach (array_intersect_key($request->request->all(), array_flip(self::FIELDS)) as $name => $value) {
            if ($value === null) {
                $values[$name] = '';
            } elseif (is_string($value) && strlen($value) <= 10000) {
                $values[$name] = $value;
            } elseif (is_array($value) && count($value) <= 100 && array_is_list($value)
                && array_all($value, fn ($item) => is_string($item) && strlen($item) <= 120)) {
                $values[$name] = $value;
            }
        }
        $request->session()->flash('_uim_form_recovery', ['context' => $context, 'bag' => $bag, 'values' => $values]);
    }
}
