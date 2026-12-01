<?php

namespace App\Services;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Permission-aware search across the active committee. Every query starts
 * from an existing policy scope (Document::visibleTo, DocumentRequest::
 * visibleTo, CommitteeRequest::visibleTo) and is then narrowed to the active
 * committee. Folder results are filtered through FolderAccess::canView.
 *
 * Counts are computed after authorization, so a zero count never confirms
 * that an inaccessible record exists.
 */
final class UnifiedSearch
{
    /** @return array<string, mixed> */
    public static function run(User $user, ?string $activeCommittee, string $query, string $type = 'all'): array
    {
        $q = trim($query);
        $type = in_array($type, ['all', 'documents', 'folders', 'requests'], true) ? $type : 'all';
        $groups = [
            'documents' => self::group('Documents', 'documents', description: 'Documents you can access.'),
            'folders' => self::group('Folders', 'folders', description: 'Folders visible to your committee.'),
            'requests' => self::group('Requests', 'requests', description: 'Document and committee requests you can access.'),
        ];

        if (mb_strlen($q) < 2 || $activeCommittee === null) {
            return ['query' => $q, 'type' => $type, 'groups' => $groups, 'total' => 0, 'too_short' => mb_strlen($q) < 2];
        }

        $like = '%'.str_replace(['%', '_'], '', $q).'%';

        if ($type === 'all' || $type === 'documents') {
            $groups['documents'] = self::documents($user, $activeCommittee, $like, $q);
        }
        if ($type === 'all' || $type === 'folders') {
            $groups['folders'] = self::folders($user, $activeCommittee, $like);
        }
        if ($type === 'all' || $type === 'requests') {
            $groups['requests'] = self::requests($user, $activeCommittee, $like, $q);
        }

        return [
            'query' => $q,
            'type' => $type,
            'groups' => $groups,
            'total' => collect($groups)->sum('count'),
            'too_short' => false,
        ];
    }

    /** @return array<string, mixed> */
    private static function documents(User $user, string $activeCommittee, string $like, string $q): array
    {
        $query = Document::visibleTo($user)
            ->where(function (Builder $visible) use ($activeCommittee): void {
                $visible->where('committee_key', $activeCommittee)
                    ->orWhereHas('shares', function (Builder $shares) use ($activeCommittee): void {
                        $shares->active()->where('committee_key', $activeCommittee)
                            ->where(function (Builder $versionScope): void {
                                $versionScope->whereNull('document_version_id')
                                    ->orWhereHas('version', fn (Builder $version) => $version->whereNotNull('approved_at'));
                            });
                    });
            })
            ->where(function (Builder $match) use ($like): void {
                $match->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('original_name', 'like', $like);
            });

        $count = (clone $query)->count();
        $items = $query->with(['folder', 'shares.version', 'shares' => fn ($shares) => $shares->active()])
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(function (Document $doc) use ($activeCommittee): array {
                $shared = $doc->committee_key !== $activeCommittee;
                $tab = $shared ? 'shared' : ($doc->status ?: 'draft');
                $url = $shared
                    ? route('member.documents', ['tab' => 'shared', 'q' => $doc->title])
                    : route('member.documents', ['tab' => $tab, 'q' => $doc->title]);

                return [
                    'kind' => 'document',
                    'icon' => 'documents',
                    'title' => $doc->title,
                    'meta' => implode(' · ', array_filter([
                        CommitteeRegistry::abbr($doc->committee_key),
                        $doc->statusLabel(),
                        $doc->formatted_size,
                    ])),
                    'description' => $doc->description ? Str::limit($doc->description, 120) : $doc->original_name,
                    'url' => $url,
                    'status' => $doc->status,
                    'date' => $doc->updated_at,
                ];
            });

        return self::group('Documents', 'documents', $count, $items, description: 'Documents you can access.', more: [
            ['label' => 'View all matching documents', 'url' => route('member.documents', ['q' => $q])],
        ]);
    }

    /** @return array<string, mixed> */
    private static function folders(User $user, string $activeCommittee, string $like): array
    {
        $query = Folder::query()
            ->whereNull('archived_at')
            ->where(function (Builder $scope) use ($activeCommittee): void {
                $scope->where(function (Builder $committee) use ($activeCommittee): void {
                    $committee->where('scope', Folder::SCOPE_COMMITTEE)
                        ->where('committee_key', $activeCommittee);
                })->orWhere('scope', Folder::SCOPE_SHARED);
            })
            ->where('name', 'like', $like)
            ->orderBy('name');

        $visible = $query->get()->filter(fn (Folder $folder): bool => FolderAccess::canView($user, $folder));
        $items = $visible->map(fn (Folder $folder): array => [
            'kind' => 'folder',
            'icon' => 'folder',
            'title' => $folder->name,
            'meta' => $folder->isShared() ? 'Council Shared' : CommitteeRegistry::abbr((string) $folder->committee_key),
            'description' => collect(FolderAccess::path($folder))->pluck('name')->implode(' / '),
            'url' => route('member.documents', ['folder' => $folder->id]),
            'status' => null,
            'date' => $folder->updated_at,
        ]);

        return self::group('Folders', 'folders', $visible->count(), $items, description: 'Folders visible to your committee.');
    }

    /** @return array<string, mixed> */
    private static function requests(User $user, string $activeCommittee, string $like, string $q): array
    {
        $accessQuery = DocumentRequest::visibleTo($user)
            ->where(function (Builder $scope) use ($activeCommittee): void {
                $scope->where('from_committee_key', $activeCommittee)
                    ->orWhere('to_committee_key', $activeCommittee);
            })
            ->where(function (Builder $match) use ($like): void {
                $match->where('subject', 'like', $like)
                    ->orWhere('purpose', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('requested_item', 'like', $like);
            });

        $accessCount = (clone $accessQuery)->count();
        $accessItems = $accessQuery->orderByDesc('updated_at')->limit(6)->get()->map(function (DocumentRequest $request) use ($activeCommittee): array {
            $tab = $request->isOffer() ? 'offers' : ($request->from_committee_key === $activeCommittee ? 'outgoing' : 'incoming');

            return [
                'kind' => 'document_request',
                'icon' => 'inbox',
                'title' => $request->subject ?: $request->requestedItemLabel(),
                'meta' => implode(' · ', array_filter([
                    $request->reference_no,
                    CommitteeRegistry::abbr($request->from_committee_key).' → '.CommitteeRegistry::abbr($request->to_committee_key),
                    ucfirst($request->status),
                ])),
                'url' => route('member.requests', ['tab' => $tab, 'q' => $request->subject ?: $request->requestedItemLabel()]),
                'status' => $request->status,
                'description' => $request->purpose ? Str::limit($request->purpose, 120) : null,
                'date' => $request->updated_at,
            ];
        });

        $committeeQuery = CommitteeRequest::visibleTo($user)
            ->where('committee_key', $activeCommittee)
            ->where(function (Builder $match) use ($like): void {
                $match->where('subject', 'like', $like)
                    ->orWhere('requester_name', 'like', $like)
                    ->orWhere('requester_email', 'like', $like)
                    ->orWhere('secretariat_remarks', 'like', $like);
            });

        $committeeCount = (clone $committeeQuery)->count();
        $committeeItems = $committeeQuery->orderByDesc('updated_at')->limit(6)->get()->map(fn (CommitteeRequest $request): array => [
            'kind' => 'committee_request',
            'icon' => 'content',
            'title' => $request->subject,
            'meta' => implode(' · ', array_filter([
                $request->reference(),
                CommitteeRegistry::abbr((string) $request->committee_key),
                $request->stageLabel(),
            ])),
            'description' => $request->requester_name ? 'Requester: '.$request->requester_name : null,
            'url' => route('member.committee-requests', ['q' => $request->subject, 'status' => $request->status]),
            'status' => $request->status,
            'date' => $request->updated_at,
        ]);

        return self::group(
            'Requests',
            'requests',
            $accessCount + $committeeCount,
            $accessItems->concat($committeeItems)->sortByDesc('date')->take(8)->values(),
            ['access' => $accessCount, 'committee' => $committeeCount],
            'Document and committee requests you can access.',
            more: [
                ['label' => 'View all matching document requests', 'url' => route('member.requests', ['q' => $q])],
                ['label' => 'View all matching committee requests', 'url' => route('member.committee-requests', ['q' => $q])],
            ],
        );
    }

    /**
     * @param  Collection<int, mixed>|null  $items
     * @param  array<string, int>|null  $breakdown
     * @return array<string, mixed>
     */
    private static function group(
        string $label,
        string $kind,
        int $count = 0,
        ?Collection $items = null,
        ?array $breakdown = null,
        string $description = '',
        array $more = [],
    ): array {
        return [
            'label' => $label,
            'kind' => $kind,
            'description' => $description,
            'count' => $count,
            'items' => $items ?? collect(),
            'breakdown' => $breakdown,
            'more' => $more,
        ];
    }
}
