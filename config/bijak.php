<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Abbreviated tax invoice limit
    |--------------------------------------------------------------------------
    |
    | A VAT-registered seller may issue a bill without the buyer's name only up
    | to this total (in rupees). Above it, the buyer must be named on the bill.
    | Set to null to switch the check off.
    |
    */

    'buyer_name_required_above' => env('BIJAK_BUYER_NAME_REQUIRED_ABOVE', 10000),

];
