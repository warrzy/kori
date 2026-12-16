<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Enums;

enum ExpenseRequestEventType: string
{
    case Created = 'created';
    case DocumentAdded = 'document_added';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Executed = 'executed';
    case Comment = 'comment';
}
