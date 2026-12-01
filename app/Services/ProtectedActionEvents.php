<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Enums\SecurityAuditOutcome;
use App\Models\User;
use App\Support\SecurityAuditEventData;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;

final class ProtectedActionEvents
{
    public function __construct(private Repository $config) {}

    public function context(User $actor): SecurityAuditContext
    {
        return new SecurityAuditContext(
            (string) $this->config->get('security-audit.origin_uuid'),
            (string) Str::uuid(), (string) Str::uuid(), 'user', (string) $actor->getKey(),
            ['role' => $actor->role, 'admin_role' => $actor->admin_role, 'admin_position' => $actor->admin_position],
        );
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed> $after @param list<string> $committees */
    public function success(SecurityAuditContext $context, int $ordinal, SecurityAuditAction $action, string $type, string $key, ?array $before, array $after, array $committees, ?array $details = null): SecurityAuditEventData
    {
        return new SecurityAuditEventData(
            $context, (string) Str::uuid7(), $ordinal, $action, SecurityAuditOutcome::Success,
            $type, $key, 'database_commit', 'passed', 'local_password',
            beforeState: $before, afterState: $after, details: $details, committeeKeys: $committees,
        );
    }

    public function rejected(
        SecurityAuditContext $context,
        SecurityAuditAction $action,
        string $type,
        ?string $key,
        string $reason,
        bool $passed,
        array $committeeKeys = [],
    ): SecurityAuditEventData {
        $admission = in_array($reason, ['proof_invalid', 'proof_missing', 'local_proof_unavailable', 'throttled', 'policy_denied'], true)
            || ($reason === 'validation_failed' && ! $passed);
        $verification = match ($reason) {
            'proof_invalid', 'proof_missing' => 'failed',
            'local_proof_unavailable' => 'unavailable',
            'policy_denied' => 'not_attempted',
            default => $passed ? 'passed' : 'not_attempted',
        };

        return new SecurityAuditEventData(
            $context, (string) Str::uuid7(), 1, $action,
            $admission ? SecurityAuditOutcome::Denied : SecurityAuditOutcome::Failure,
            $type, $reason === 'policy_denied' ? null : $key, $admission ? 'admission' : 'observation', $verification,
            $verification === 'not_attempted' ? 'none' : 'local_password', reasonCode: $reason,
            committeeKeys: $committeeKeys,
        );
    }

    public function effect(SecurityAuditContext $context, int $ordinal, string $key, string $causation, string $code, bool $completed): SecurityAuditEventData
    {
        return new SecurityAuditEventData(
            $context, (string) Str::uuid7(), $ordinal,
            $completed ? SecurityAuditAction::EffectCompleted : SecurityAuditAction::EffectFailed,
            $completed ? SecurityAuditOutcome::Success : SecurityAuditOutcome::Failure,
            'user', $key, 'external_effect', 'not_required', 'none',
            reasonCode: $completed ? null : 'effect_failed', causationEventUuid: $causation,
            afterState: ['effect_code' => $code, 'absent' => $completed],
        );
    }
}
