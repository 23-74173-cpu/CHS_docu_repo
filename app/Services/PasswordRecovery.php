<?php

namespace App\Services;

use App\Enums\SecurityAuditAction;
use App\Enums\SecurityAuditOutcome;
use App\Models\User;
use App\Support\SecurityAuditEventData;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Throwable;

final class PasswordRecovery
{
    public function sendResetLink(string $email): string
    {
        if (! config('password-recovery.enabled')) {
            return Password::RESET_LINK_SENT;
        }

        $broker = Password::broker();

        return $broker->sendResetLink(['email' => $email], function (CanResetPassword $candidate, string $token) use ($broker): string {
            if (! $candidate instanceof User) {
                $broker->deleteToken($candidate);

                return Password::RESET_LINK_SENT;
            }

            $user = User::query()->find($candidate->getAuthIdentifier());
            if (! $this->eligible($user) || $user->email !== $candidate->getEmailForPasswordReset()) {
                $broker->deleteToken($candidate);

                return Password::RESET_LINK_SENT;
            }

            try {
                $user->sendPasswordResetNotification($token);
            } catch (Throwable) {
                $broker->deleteToken($candidate);
                Log::warning('Password recovery notification delivery failed.', ['account_id' => $user->getKey()]);

                return Password::RESET_LINK_SENT;
            }

            try {
                event(new PasswordResetLinkSent($user));
            } catch (Throwable) {
                Log::warning('Password recovery event listener failed.', ['account_id' => $user->getKey()]);
            }

            return Password::RESET_LINK_SENT;
        });
    }

    /** @param array{email: string, token: string, password: string} $credentials */
    public function reset(#[SensitiveParameter] array $credentials): string
    {
        if (! config('password-recovery.enabled')) {
            return Password::INVALID_TOKEN;
        }

        $connection = DB::connection();
        $resetUserId = null;
        $broker = Password::broker();

        $status = $connection->transaction(function () use ($connection, $credentials, $broker, &$resetUserId): string {
            return $broker->reset($credentials, function (CanResetPassword $candidate, #[SensitiveParameter] string $password) use ($connection, $credentials, $broker, &$resetUserId): void {
                if (! $candidate instanceof User) {
                    $this->invalidResetLink();
                }

                $user = (new User)->setConnection($connection->getName())->newQuery()
                    ->lockForUpdate()->find($candidate->getAuthIdentifier());

                if (! $this->eligible($user) || $user->email !== $candidate->getEmailForPasswordReset()) {
                    $this->invalidResetLink();
                }

                $brokerName = config('auth.defaults.passwords');
                $tokenTable = config("auth.passwords.{$brokerName}.table");
                $token = $connection->table($tokenTable)
                    ->where('email', $user->getEmailForPasswordReset())
                    ->lockForUpdate()
                    ->first();

                // The row lock serializes concurrent submissions. The broker's
                // first check may have read a snapshot before another reset consumed it.
                if ($token === null || ! $broker->tokenExists($user, $credentials['token'])) {
                    $this->invalidResetLink();
                }

                $user->password = $password;
                AccountSession::markRevoked($user);

                $context = app(ProtectedActionEvents::class)->context($user);
                $event = new SecurityAuditEventData(
                    $context,
                    (string) Str::uuid7(),
                    1,
                    SecurityAuditAction::CredentialPasswordReset,
                    SecurityAuditOutcome::Success,
                    'user',
                    (string) $user->getKey(),
                    'database_commit',
                    'passed',
                    'email_reset_token',
                    afterState: ['changed' => true, 'credential_kind' => 'local'],
                    committeeKeys: CommitteeRegistry::keys(),
                );

                app(SecurityAudit::class)->appendRequiredSuccess($connection, $event, $user);
                $resetUserId = $user->getKey();
            });
        }, 1);

        if ($status === Password::PASSWORD_RESET && $resetUserId !== null) {
            $user = User::query()->find($resetUserId);
            if ($user !== null) {
                try {
                    AccountSession::forget($user);
                } catch (Throwable) {
                    // The committed database marker is authoritative; stale cache
                    // cannot restore a revoked session.
                    Log::warning('Password reset session-cache cleanup is pending.', ['account_id' => $resetUserId]);
                }
                try {
                    event(new PasswordReset($user));
                } catch (Throwable) {
                    Log::warning('Password reset event listener failed.', ['account_id' => $resetUserId]);
                }
            }
        }

        return $status;
    }

    private function eligible(?User $user): bool
    {
        return $user !== null
            && $user->email_verified_at !== null
            && in_array($user->role, [User::ROLE_MEMBER, User::ROLE_ADMIN], true);
    }

    private function invalidResetLink(): never
    {
        throw ValidationException::withMessages([
            'email' => 'This reset link is invalid or expired. Request another link.',
        ]);
    }
}
