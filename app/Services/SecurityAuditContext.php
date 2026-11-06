<?php

namespace App\Services;

use InvalidArgumentException;

/** Server-created once per command; never hydrate from a Request or cache proof. */
final readonly class SecurityAuditContext
{
    public ?string $actorKey;

    /** @var array{role: string, admin_role: ?string, admin_position: ?string}|null */
    public ?array $actorScope;

    /** @param array{role: string, admin_role: ?string, admin_position: ?string}|null $actorScope */
    public function __construct(
        public string $originUuid,
        public string $operationUuid,
        public string $requestUuid,
        public string $actorKind,
        mixed $actorKey,
        ?array $actorScope,
    ) {
        if (! self::isUuid($originUuid) || ! self::isUuid($operationUuid) || ! self::isUuid($requestUuid)) {
            throw new InvalidArgumentException('Invalid security audit context.');
        }

        $valid = match ($actorKind) {
            'user' => self::isId($actorKey) && self::validScope($actorScope),
            'anonymous' => $actorKey === null && $actorScope === null,
            'system' => in_array($actorKey, ['security_effects', 'security_reconciliation'], true) && $actorScope === null,
            default => false,
        };

        if (! $valid) {
            throw new InvalidArgumentException('Invalid security audit context.');
        }
        $this->actorKey = $actorKey;
        // Copy each scalar: readonly alone does not break caller-owned PHP array references.
        $this->actorScope = $actorScope === null ? null : [
            'role' => $actorScope['role'],
            'admin_role' => $actorScope['admin_role'],
            'admin_position' => $actorScope['admin_position'],
        ];
    }

    public static function isUuid(mixed $value, bool $versionSeven = false): bool
    {
        return is_string($value) && preg_match(
            $versionSeven
                ? '/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D'
                : '/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D',
            $value,
        ) === 1;
    }

    public static function isId(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[1-9][0-9]{0,19}\z/D', $value) === 1
            && (strlen($value) < 20 || strcmp($value, '18446744073709551615') <= 0);
    }

    /** @param array<string, mixed>|null $scope */
    private static function validScope(?array $scope): bool
    {
        if ($scope === null || count($scope) !== 3 || array_diff(array_keys($scope), ['role', 'admin_role', 'admin_position']) !== []) {
            return false;
        }

        return match ($scope['role']) {
            'member' => $scope['admin_role'] === null && $scope['admin_position'] === null,
            'admin' => match ($scope['admin_role']) {
                null, 'adviser' => $scope['admin_position'] === null,
                'executive' => in_array($scope['admin_position'], ['president', 'vp_internal', 'vp_external'], true),
                default => false,
            },
            default => false,
        };
    }
}
