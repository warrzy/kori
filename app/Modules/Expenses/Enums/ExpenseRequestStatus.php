<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Enums;

enum ExpenseRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case PendingSecondApproval = 'pending_second_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Executed = 'executed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Submitted => 'Soumise',
            self::PendingSecondApproval => 'En attente (2e validation)',
            self::Approved => 'Approuvée',
            self::Rejected => 'Refusée',
            self::Executed => 'Exécutée',
        };
    }

    public function canEdit(): bool
    {
        return $this === self::Draft;
    }

    public function canSubmit(): bool
    {
        return $this === self::Draft;
    }

    public function canApprove(): bool
    {
        return $this === self::Submitted || $this === self::PendingSecondApproval;
    }

    public function canReject(): bool
    {
        return $this === self::Submitted || $this === self::PendingSecondApproval;
    }

    public function canExecute(): bool
    {
        return $this === self::Approved;
    }
}
