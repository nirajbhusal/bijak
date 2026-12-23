<?php

namespace App\Enums;

enum TaxCategory: string
{
    case Taxable = 'taxable';      // 13% VAT
    case Exempt = 'exempt';        // कर छुट
    case ZeroRated = 'zero_rated'; // export etc.
}
