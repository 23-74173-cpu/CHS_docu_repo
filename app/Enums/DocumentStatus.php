<?php

namespace App\Enums;

/**
 * Single source of truth for the internal document approval workflow.
 *
 * Workflow: members upload drafts; a Project Head submits -> an assigned
 * Committee Member reviews -> a Facilitating Officer approves. Existing
 * pending records retain their recorded workflow stage.
 */
enum DocumentStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case PendingApproval = 'pending_approval';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingReview => 'Pending review',
            self::PendingApproval => 'Pending approval',
            self::RevisionRequired => 'Revision required',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Approved || $this === self::Rejected;
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }

    public static function tryFromValue(?string $value): ?self
    {
        return $value === null || $value === '' ? null : self::tryFrom($value);
    }
}
