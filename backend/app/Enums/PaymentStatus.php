<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    // Payment-record level states (orders keep using the four above).
    case Pending = 'pending';
    case PendingVerification = 'pending_verification';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
