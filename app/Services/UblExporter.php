<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\Money;
use XMLWriter;

/**
 * Writes one bill, credit note or debit note as a UBL 2.1 document.
 * This is plain OASIS UBL 2.1; Nepal has not published a profile of its own to follow.
 */
class UblExporter
{
    private const CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    private const CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';

    public function export(Document $document): string
    {
        $document->loadMissing('business', 'lines', 'reference');
        $credit = $document->type === DocumentType::CreditNote;
        $root = $credit ? 'CreditNote' : 'Invoice';
        $amount = function (XMLWriter $xml, string $name, string $value): void {
            $xml->startElement($name);
            $xml->writeAttribute('currencyID', 'NPR');
            $xml->text($value);
            $xml->endElement();
        };

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($root);
        $xml->writeAttribute('xmlns', "urn:oasis:names:specification:ubl:schema:xsd:{$root}-2");
        $xml->writeAttribute('xmlns:cbc', self::CBC);
        $xml->writeAttribute('xmlns:cac', self::CAC);
        $xml->writeElement('cbc:UBLVersionID', '2.1');
        $xml->writeElement('cbc:ID', $document->fiscal_year.'/'.$document->number);
        $xml->writeElement('cbc:IssueDate', $document->issued_on->format('Y-m-d'));
        if (! $credit) {
            // UN/CEFACT 1001: 380 commercial invoice, 383 debit note.
            $xml->writeElement('cbc:InvoiceTypeCode', $document->type === DocumentType::DebitNote ? '383' : '380');
        }
        $xml->writeElement('cbc:Note', 'Date (BS): '.$document->issued_on_bs.($document->reason ? '. Reason: '.$document->reason : ''));
        $xml->writeElement('cbc:DocumentCurrencyCode', 'NPR');
        if ($document->reference) {
            $xml->startElement('cac:BillingReference');
            $xml->startElement('cac:InvoiceDocumentReference');
            $xml->writeElement('cbc:ID', $document->reference->fiscal_year.'/'.$document->reference->number);
            $xml->endElement();
            $xml->endElement();
        }

        $party = function (string $role, ?string $name, ?string $pan, ?string $address) use ($xml): void {
            $xml->startElement("cac:{$role}");
            $xml->startElement('cac:Party');
            $xml->startElement('cac:PartyName');
            $xml->writeElement('cbc:Name', $name ?: 'Cash customer');
            $xml->endElement();
            $xml->startElement('cac:PostalAddress');
            if ($address) {
                $xml->writeElement('cbc:StreetName', $address);
            }
            $xml->startElement('cac:Country');
            $xml->writeElement('cbc:IdentificationCode', 'NP');
            $xml->endElement();
            $xml->endElement();
            if ($pan) {
                $xml->startElement('cac:PartyTaxScheme');
                $xml->writeElement('cbc:CompanyID', $pan);
                $xml->startElement('cac:TaxScheme');
                $xml->writeElement('cbc:ID', 'VAT');
                $xml->endElement();
                $xml->endElement();
            }
            $xml->endElement();
            $xml->endElement();
        };
        $party('AccountingSupplierParty', $document->business->name, $document->business->pan, $document->business->address);
        $party('AccountingCustomerParty', $document->buyer_name, $document->buyer_pan, $document->buyer_address);

        $net = Money::format(Money::toPaisa($document->taxable_amount) + Money::toPaisa($document->exempt_amount) + Money::toPaisa($document->zero_rated_amount));
        $xml->startElement('cac:TaxTotal');
        $amount($xml, 'cbc:TaxAmount', $document->vat_amount);
        $xml->startElement('cac:TaxSubtotal');
        $amount($xml, 'cbc:TaxableAmount', $document->taxable_amount);
        $amount($xml, 'cbc:TaxAmount', $document->vat_amount);
        $xml->startElement('cac:TaxCategory');
        $xml->writeElement('cbc:ID', 'S');
        $xml->writeElement('cbc:Percent', (string) DocumentIssuer::VAT_PERCENT);
        $xml->startElement('cac:TaxScheme');
        $xml->writeElement('cbc:ID', 'VAT');
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('cac:LegalMonetaryTotal');
        $amount($xml, 'cbc:LineExtensionAmount', $net);
        $amount($xml, 'cbc:TaxExclusiveAmount', $net);
        $amount($xml, 'cbc:TaxInclusiveAmount', $document->total_amount);
        $amount($xml, 'cbc:PayableAmount', $document->total_amount);
        $xml->endElement();

        foreach ($document->lines as $index => $line) {
            $lineNet = Money::format(Money::divRound(Money::scale((string) $line->quantity, 3) * Money::toPaisa($line->rate), 1000) - Money::toPaisa($line->discount));
            $xml->startElement($credit ? 'cac:CreditNoteLine' : 'cac:InvoiceLine');
            $xml->writeElement('cbc:ID', (string) ($index + 1));
            $xml->startElement($credit ? 'cbc:CreditedQuantity' : 'cbc:InvoicedQuantity');
            $xml->writeAttribute('unitCode', 'C62');
            $xml->text((string) $line->quantity);
            $xml->endElement();
            $amount($xml, 'cbc:LineExtensionAmount', $lineNet);
            $xml->startElement('cac:Item');
            $xml->writeElement('cbc:Name', $line->description);
            $xml->startElement('cac:ClassifiedTaxCategory');
            $xml->writeElement('cbc:ID', ['taxable' => 'S', 'exempt' => 'E', 'zero_rated' => 'Z'][$line->tax_category] ?? 'S');
            $xml->writeElement('cbc:Percent', $line->tax_category === 'taxable' ? (string) DocumentIssuer::VAT_PERCENT : '0');
            $xml->startElement('cac:TaxScheme');
            $xml->writeElement('cbc:ID', 'VAT');
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
            $xml->startElement('cac:Price');
            $amount($xml, 'cbc:PriceAmount', $line->rate);
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
