<?php

namespace App\Support;

use InvalidArgumentException;

final class MemberAssignmentDelta
{
    /**
     * @param  list<array{committee_key: string, position: string, active: bool, expires_at?: ?string}>  $persisted
     * @param  list<array{committee_key: string, position: string, active: bool, expires_at?: ?string}>  $desired
     * @param  list<string>  $known
     * @return array{changed: bool, before: array<string, mixed>, after: array<string, mixed>}
     */
    public static function compare(array $persisted, ?string $legacyKey, ?string $legacyPosition, array $desired, array $known): array
    {
        if ($persisted === [] && $legacyKey !== null && $legacyKey !== '') {
            $persisted = [['committee_key' => $legacyKey, 'position' => $legacyPosition ?: 'Member', 'active' => true, 'expires_at' => null]];
        }
        $before = self::normalize($persisted, $known);
        $after = self::normalize($desired, $known);
        $changed = $before !== $after;
        $beforeProjection = self::projection($before);
        $afterProjection = self::projection($after);
        $customBefore = [];
        $customAfter = [];
        foreach ($before as $index => $row) {
            if ($beforeProjection[$index]['position'] === 'custom') {
                $customBefore[] = [$row['committee_key'], $row['position']];
            }
        }
        foreach ($after as $index => $row) {
            if ($afterProjection[$index]['position'] === 'custom') {
                $customAfter[] = [$row['committee_key'], $row['position']];
            }
        }
        $customChanged = $customBefore !== $customAfter;

        return [
            'changed' => $changed,
            'before' => ['assignments' => $beforeProjection, 'custom_position_changed' => false],
            'after' => ['assignments' => $afterProjection, 'custom_position_changed' => $customChanged],
        ];
    }

    /** @param array<int, array<string, mixed>> $rows @param list<string> $known @return list<array<string, mixed>> */
    private static function normalize(array $rows, array $known): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (($row['active'] ?? true) === false) {
                continue;
            }
            if (! in_array($row['committee_key'] ?? null, $known, true) || ! is_string($row['position'] ?? null)) {
                throw new InvalidArgumentException('Unknown assignment state.');
            }
            $key = $row['committee_key']."\0".mb_strtolower(trim($row['position']));
            if (isset($result[$key])) {
                throw new InvalidArgumentException('Duplicate assignment state.');
            }
            $result[$key] = [
                'committee_key' => $row['committee_key'], 'position' => mb_strtolower(trim($row['position'])),
                'active' => true, 'expires_at' => $row['expires_at'] ?? null,
            ];
        }
        ksort($result, SORT_STRING);

        return array_values($result);
    }

    /** @param list<array<string, mixed>> $rows @return list<array<string, mixed>> */
    private static function projection(array $rows): array
    {
        $positions = ['member', 'officer', 'auditor', 'project head', 'facilitating officer', 'secretary general', 'secretariat'];

        return array_map(function (array $row) use ($positions): array {
            $row['position'] = in_array($row['position'], $positions, true) ? str_replace(' ', '_', $row['position']) : 'custom';

            return $row;
        }, $rows);
    }
}
