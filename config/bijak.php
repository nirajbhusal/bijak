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

    /*
    |--------------------------------------------------------------------------
    | Abbreviated tax invoice
    |--------------------------------------------------------------------------
    |
    | The largest total (in rupees, VAT included) for which a VAT-registered
    | seller may issue an abbreviated tax invoice to a buyer without a PAN.
    | Set to null to switch abbreviated tax invoices off.
    |
    */

    'abbreviated_invoice_up_to' => env('BIJAK_ABBREVIATED_INVOICE_UP_TO', 10000),

    /*
    |--------------------------------------------------------------------------
    | TDS payment types
    |--------------------------------------------------------------------------
    |
    | Kinds of payment offered on a TDS certificate, each with the rate the
    | form starts with. The rates are starting points only and have not been
    | checked against the current Finance Act: the user can change the rate
    | on every certificate.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | VAT refund on digital payments
    |--------------------------------------------------------------------------
    |
    | Share of the VAT recorded as refundable to the customer when a bill is
    | paid through a digital payment device (Annex 8 of the 2074 procedure
    | says ten percent). Set to 0 if the scheme is not in force.
    |
    */

    'digital_vat_refund_percent' => (int) env('BIJAK_DIGITAL_VAT_REFUND_PERCENT', 10),

    'tds_payment_types' => [
        'rent' => ['label' => 'Rent', 'rate' => '10'],
        'service_vat' => ['label' => 'Service fee (payee is VAT registered)', 'rate' => '1.5'],
        'service' => ['label' => 'Service fee (payee is not VAT registered)', 'rate' => '15'],
        'contract' => ['label' => 'Contract payment', 'rate' => '1.5'],
        'commission' => ['label' => 'Commission', 'rate' => '15'],
        'interest' => ['label' => 'Interest', 'rate' => '15'],
        'other' => ['label' => 'Other', 'rate' => '15'],
    ],

];
