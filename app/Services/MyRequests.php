<?php

namespace App\Services;

use App\Models\CommitteeRequest;
use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MyRequests
{
    /**
     * @param  array{type?: ?string, q?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string, page?: ?int}  $filters
     * @return LengthAwarePaginator<int, CommitteeRequest|DocumentRequest>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        // Ownership narrows visibility; it never replaces the existing scopes.
        $committees = CommitteeRequest::visibleTo($user)->where('created_by', $user->id);
        $documents = DocumentRequest::visibleTo($user)->where('created_by', $user->id)
            ->where('kind', DocumentRequest::KIND_REQUEST);
        $this->filter($committees, $filters, 'CR');
        $this->filter($documents, $filters, 'DR');

        if (($filters['type'] ?? 'all') === 'document') {
            $committees->whereRaw('1 = 0');
        } elseif (($filters['type'] ?? 'all') === 'committee') {
            $documents->whereRaw('1 = 0');
        }

        // Paginate the mixed index in SQL, not an unbounded merged collection.
        $index = (clone $committees)->select(['id', 'created_at'])->selectRaw("'committee' AS request_type")->toBase()
            ->unionAll((clone $documents)->select(['id', 'created_at'])->selectRaw("'document' AS request_type")->toBase());
        $page = DB::query()->fromSub($index, 'owned_requests')->orderByDesc('created_at')
            ->orderBy('request_type')->orderByDesc('id')->paginate(12, ['*'], 'page', $filters['page'] ?? 1);

        $committeeIds = $page->getCollection()->where('request_type', 'committee')->pluck('id');
        $documentIds = $page->getCollection()->where('request_type', 'document')->pluck('id');
        $committeeModels = (clone $committees)->whereIn('id', $committeeIds)->with([
            'creator', 'decider', 'assignee', 'reviewedBy', 'approvalAssignee', 'approvalReassignedBy', 'activities.user',
            'documentFulfillment' => fn ($query) => $query->visibleTo($user),
        ])->get()->keyBy('id');
        $documentModels = (clone $documents)->whereIn('id', $documentIds)->with(['creator', 'decider', 'shares.document'])->get()->keyBy('id');

        if ($documentModels->isNotEmpty()) {
            DocumentRequests::loadHistory(new LengthAwarePaginator($documentModels->values(), $documentModels->count(), 12));
        }

        $models = $page->getCollection()->map(fn ($row) => $row->request_type === 'committee'
            ? $committeeModels->get($row->id) : $documentModels->get($row->id))->filter()->values();

        return new LengthAwarePaginator($models, $page->total(), $page->perPage(), $page->currentPage(), $page->getOptions());
    }

    /** @param array{type?: ?string, q?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string, page?: ?int} $filters */
    private function filter(Builder $query, array $filters, string $referencePrefix): void
    {
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
            $query->where(function (Builder $search) use ($term, $escaped, $referencePrefix): void {
                $search->where('subject', 'like', '%'.$escaped.'%');
                if (preg_match('/\A'.$referencePrefix.'-([1-9][0-9]*)\z/i', $term, $matches)) {
                    $search->orWhere('id', $matches[1]);
                }
            });
        }
    }
}
