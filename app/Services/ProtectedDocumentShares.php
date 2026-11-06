<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use App\Support\ProtectedGrantState;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ProtectedDocumentShares
{
    public function __construct(private ProtectedAction $actions) {}

    public function revoke(Request $request, Document $document, DocumentShare $share): void
    {
        $this->actions->run(
            $request, $share, 'revoke', SecurityAuditAction::DocumentGrantRevoked,
            ProtectedGrantState::document(...),
            function (User $actor, DocumentShare $locked): void {
                $locked->delete();
                DocumentActivity::create([
                    'document_id' => $locked->document_id, 'user_id' => $actor->id, 'action' => DocumentActivity::UNSHARED,
                    'meta' => $locked->isDirect() ? ['to_user_id' => $locked->recipient_user_id] : ['from' => $locked->committee_key],
                ]);
            },
            fn (): array => ['revoked' => true],
            $this->authorize($document),
        );
    }

    public function changeExpiry(Request $request, Document $document, DocumentShare $share, ?DateTimeInterface $expiry): void
    {
        $this->actions->run(
            $request, $share, 'revoke', SecurityAuditAction::DocumentGrantChanged,
            ProtectedGrantState::document(...),
            function (User $actor, DocumentShare $locked) use ($expiry): void {
                $locked->expires_at = $expiry;
                $locked->save();
            },
            ProtectedGrantState::document(...),
            $this->authorize($document),
            fn (DocumentShare $locked): bool => ProtectedGrantState::time($locked->expires_at) !== ProtectedGrantState::time($expiry),
        );
    }

    private function authorize(Document $document): \Closure
    {
        return function (User $actor, DocumentShare $locked) use ($document): void {
            $parent = $locked->document()->lockForUpdate()->findOrFail($document->id);
            Gate::forUser($actor)->authorize('revoke', $parent);
        };
    }

    public function manageRequest(Request $request, DocumentRequest $parent, DocumentShare $share, string $action, ?int $days): void
    {
        abort_unless(in_array($action, ['revoke', 'extend'], true), 422);
        $this->actions->run(
            $request, $share, 'manageGrant', $action === 'revoke' ? SecurityAuditAction::DocumentGrantRevoked : SecurityAuditAction::DocumentGrantChanged,
            ProtectedGrantState::document(...),
            function (User $actor, DocumentShare $locked) use ($parent, $action, $days): void {
                DocumentRequests::manageGrant($actor, $parent, $locked->id, $action, $days);
                $locked->refresh();
            },
            $action === 'revoke' ? fn (): array => ['revoked' => true] : ProtectedGrantState::document(...),
            function (User $actor, DocumentShare $locked) use ($parent): void {
                $request = $parent->newQuery()->lockForUpdate()->findOrFail($parent->id);
                abort_unless((int) $locked->request_id === (int) $request->id, 404);
                $document = $locked->document()->lockForUpdate()->firstOrFail();
                $locked->setRelation('document', $document);
                Gate::forUser($actor)->authorize('manageGrant', [$request, $locked]);
            },
            fn (DocumentShare $locked): bool => $action !== 'revoke' || $locked->isActive(),
        );
    }
}
