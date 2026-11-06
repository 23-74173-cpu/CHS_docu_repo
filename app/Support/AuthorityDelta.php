<?php

namespace App\Support;

use App\Services\SecurityAuditContext;
use InvalidArgumentException;

final class AuthorityDelta
{
    /**
     * @param  list<array{stage: string, user_id: string, active: bool}>  $existing
     * @param  list<int|string>  $reviewers  @param list<int|string> $approvers
     * @return list<array{before: array<string, mixed>, after: array<string, mixed>, details: array<string, mixed>}>
     */
    public static function chunks(string $committee, array $existing, array $reviewers, array $approvers): array
    {
        $result = [];
        foreach (['review' => $reviewers, 'approval' => $approvers] as $stage => $selected) {
            $before = [];
            foreach ($existing as $row) {
                if (! in_array($row['stage'], ['review', 'approval'], true)) {
                    throw new InvalidArgumentException('Unknown authority stage.');
                }
                if ($row['stage'] === $stage) {
                    $before[(string) $row['user_id']] = $row['active'];
                }
            }
            $wanted = [];
            foreach ($selected as $id) {
                if (! SecurityAuditContext::isId((string) $id) || (string) (int) $id !== (string) $id) {
                    throw new InvalidArgumentException('Invalid authority identity.');
                }
                $wanted[(string) $id] = true;
            }
            $keys = array_unique([...array_keys($before), ...array_keys($wanted)]);
            sort($keys, SORT_NUMERIC);
            $changes = [];
            foreach ($keys as $id) {
                if (($before[$id] ?? false) !== isset($wanted[$id])) {
                    $changes[] = (string) $id;
                }
            }
            $chunks = array_chunk($changes, 32);
            foreach ($chunks as $index => $ids) {
                $old = [];
                $new = [];
                foreach ($ids as $id) {
                    $base = ['committee_key' => $committee, 'stage' => $stage, 'user_id' => (string) $id];
                    if (array_key_exists($id, $before)) {
                        $old[] = $base + ['active' => $before[$id]];
                    }
                    $new[] = $base + ['active' => isset($wanted[$id])];
                }
                $result[] = [
                    'before' => ['authorities' => $old], 'after' => ['authorities' => $new],
                    'details' => ['committee_key' => $committee, 'stage' => $stage, 'chunk_index' => $index, 'chunk_count' => count($chunks)],
                ];
            }
        }

        return $result;
    }
}
