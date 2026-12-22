<?php

namespace App\Enums;

enum BankTransactionStatus: string
{
    /** Paid a pending payment, which is now activated. */
    case Matched = 'matched';

    /** Money in, but no pending payment carries its transfer code. */
    case Unmatched = 'unmatched';

    /** It carries the code of a payment but is less than the price, so nothing was activated. */
    case Underpaid = 'underpaid';

    /** Money into the tuition account from someone matching a user's bank details: waits for an admin to approve it on the tuition page. */
    case TuitionPending = 'tuition_pending';

    /** A tuition transfer an admin approved: it was added to the tuition of a learner for a month. */
    case TuitionApproved = 'tuition_approved';

    /** Money out, or money into another account: not ours to handle. */
    case Ignored = 'ignored';
}
