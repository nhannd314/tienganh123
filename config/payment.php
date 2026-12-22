<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bank account for transfers
    |--------------------------------------------------------------------------
    |
    | Where learners send the money for a course. The QR code is built from the bank BIN (the 6-digit VietQR bank id,
    | e.g. 970436 for Vietcombank) and the account number.
    |
    */

    'bank' => [
        'name' => env('PAYMENT_BANK_NAME'),
        'bin' => env('PAYMENT_BANK_BIN'),
        'account_number' => env('PAYMENT_BANK_ACCOUNT_NUMBER'),
        'account_name' => env('PAYMENT_BANK_ACCOUNT_NAME'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tuition account
    |--------------------------------------------------------------------------
    |
    | A second account (BIDV) parents can pay tuition into, apart from the account above, which is for courses and
    | membership. Leave it empty, or the same as the account above, to take tuition into that one: there a transfer is
    | tuition when it carries no course code and points to a learner. Transfers into the tuition account are matched to a user by the sender's name or
    | account number against the user's affiliate bank fields, and wait on the tuition page for approval.
    |
    */

    'tuition_bank' => [
        'name' => env('PAYMENT_TUITION_BANK_NAME'),
        'bin' => env('PAYMENT_TUITION_BANK_BIN'),
        'account_number' => env('PAYMENT_TUITION_BANK_ACCOUNT_NUMBER'),
        'account_name' => env('PAYMENT_TUITION_BANK_ACCOUNT_NAME'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transfer content prefix
    |--------------------------------------------------------------------------
    |
    | Every transfer carries a code made of this prefix and random letters and digits, which tells the payments apart.
    |
    */

    'transfer_prefix' => env('PAYMENT_TRANSFER_PREFIX', 'FE'),

    /*
    |--------------------------------------------------------------------------
    | Notification email
    |--------------------------------------------------------------------------
    |
    | Who is mailed about every transfer into the account: paid, short of the price, or without a matching code.
    |
    */

    'notify_email' => env('PAYMENT_NOTIFY_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Subscription cycles
    |--------------------------------------------------------------------------
    |
    | The number of months a course can be bought for, each with the percentage taken off the monthly price times the
    | months. The first cycle is the one chosen by default.
    |
    */

    'cycles' => [
        1 => 0,
        3 => 5,
        6 => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Membership
    |--------------------------------------------------------------------------
    |
    | The membership opens every course and the members-only features. It is bought by the month at `monthly_price`
    | (`regular_price` is the crossed-out price before the sale); `cycles` maps the months it can be bought for to the
    | percentage taken off the monthly price times the months. The first cycle is the one chosen by default.
    |
    */

    'membership' => [
        'monthly_price' => 99000,
        'regular_price' => 198000,
        'cycles' => [
            1 => 0,
            3 => 5,
            6 => 10,
            12 => 20,
        ],
    ],

];
