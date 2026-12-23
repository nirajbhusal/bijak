<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Document;
use App\Models\User;
use App\Services\DocumentIssuer;
use App\Support\TableExport;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class ExportAndBillFormatTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware']);
        $this->owner = User::factory()->create(['business_id' => $business->id, 'name' => 'Asha']);
    }

    /** @param  array<string, mixed>  $extra */
    private function bill(string $rate = '1000.00', array $extra = []): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, $extra + [
            'buyer_name' => 'Ram & Sons', 'issued_by' => $this->owner->id,
            'lines' => [['description' => 'Cement', 'quantity' => '2', 'rate' => $rate]],
        ]);
    }

    /** @return array<string, array{string}> */
    public static function reports(): array
    {
        return ['sales register' => ['reports.sales-register'], 'sales book' => ['reports.sales-book'],
            'cancelled bills' => ['reports.cancelled-bills'], 'activity log' => ['reports.activity']];
    }

    #[DataProvider('reports')]
    public function test_every_report_downloads_as_excel_xml_and_pdf(string $route): void
    {
        $this->bill();
        $this->actingAs($this->owner);

        $this->get(route($route))->assertOk()->assertSee('format=xlsx', false)->assertSee('format=pdf', false);

        $xlsx = $this->get(route($route, ['format' => 'xlsx']))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $xlsx->getContent());

        $xml = $this->get(route($route, ['format' => 'xml']))->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));

        $pdf = $this->get(route($route, ['format' => 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_excel_file_holds_the_rows_with_amounts_as_numbers(): void
    {
        $this->bill();
        $content = $this->actingAs($this->owner)->get(route('reports.sales-register', ['format' => 'xlsx']))->getContent();
        $path = tempnam(sys_get_temp_dir(), 'test-xlsx');
        file_put_contents($path, $content);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
        $zip->close();
        unlink($path);

        $rows = simplexml_load_string($sheet)->sheetData->row;
        $this->assertCount(2, $rows);
        $this->assertSame('Fiscal_Year', (string) $rows[0]->c[0]->is->t);
        $this->assertSame('Ram & Sons', (string) $rows[1]->c[2]->is->t);
        $this->assertSame('2260.00', (string) $rows[1]->c[9]->v);
    }

    public function test_xml_escapes_text_and_names_fields_after_the_columns(): void
    {
        $this->bill();

        $xml = simplexml_load_string($this->actingAs($this->owner)->get(route('reports.sales-register', ['format' => 'xml']))->getContent());

        $this->assertSame('Ram & Sons', (string) $xml->row[0]->Customer_name);
        $this->assertSame('2260.00', (string) $xml->row[0]->Total_Amount);
    }

    public function test_pdf_splits_long_reports_into_pages_and_embeds_a_font_for_nepali_text(): void
    {
        $rows = array_fill(0, 120, ['2083-09-08', 'राम (Ram) \\ & Sons', '100.00']);

        $pdf = TableExport::pdf('Test', ['Date', 'Name', 'Amount'], $rows);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1, preg_match_all('#/Type\s*/Page\b#', $pdf));
        $this->assertStringContainsString('FreeSans', $pdf);
    }

    public function test_a_bill_downloads_as_ubl_xml_with_matching_totals(): void
    {
        $bill = app(DocumentIssuer::class)->issue($this->owner->business, [
            'buyer_name' => 'Ram & Sons', 'buyer_pan' => '987654321',
            'lines' => [['description' => 'Cement <50kg>', 'quantity' => '2', 'rate' => '1000.00', 'discount' => '100']],
        ]);

        $response = $this->actingAs($this->owner)->get(route('bills.ubl', $bill))->assertOk()->assertHeader('Content-Type', 'application/xml');
        $xml = simplexml_load_string($response->getContent());
        $cbc = $xml->children('urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $cac = $xml->children('urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');

        $this->assertSame('Invoice', $xml->getName());
        $this->assertSame($bill->fiscal_year.'/1', (string) $cbc->ID);
        $this->assertSame('380', (string) $cbc->InvoiceTypeCode);
        $this->assertSame('2147.00', (string) $cac->LegalMonetaryTotal->children($cbc->getNamespaces()['cbc'] ?? 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2')->PayableAmount);
        $this->assertStringContainsString('<cbc:Name>Cement &lt;50kg&gt;</cbc:Name>', $response->getContent());
        $this->assertStringContainsString('<cbc:TaxAmount currencyID="NPR">247.00</cbc:TaxAmount>', $response->getContent());
        $this->assertStringContainsString('<cbc:LineExtensionAmount currencyID="NPR">1900.00</cbc:LineExtensionAmount>', $response->getContent());
    }

    public function test_an_unknown_export_format_shows_the_report_page(): void
    {
        $this->actingAs($this->owner)->get(route('reports.sales-register', ['format' => 'exe']))->assertOk()->assertSee('Sales register');
    }

    public function test_buyer_address_is_kept_on_the_bill_and_cannot_be_changed(): void
    {
        $this->actingAs($this->owner)->post(route('bills.store'), [
            'buyer_name' => 'Ram', 'buyer_address' => 'Pokhara-8', 'payment_mode' => 'cash',
            'lines' => [['description' => 'Cement', 'quantity' => '1', 'rate' => '100', 'tax_category' => 'taxable']],
        ])->assertRedirect();

        $bill = Document::query()->sole();
        $this->assertSame('Pokhara-8', $bill->buyer_address);
        $this->get(route('bills.show', $bill))->assertSee('Customer address:')->assertSee('Pokhara-8');

        $this->expectException(QueryException::class);
        DB::table('documents')->where('id', $bill->id)->update(['buyer_address' => 'Elsewhere']);
    }

    public function test_an_abbreviated_tax_invoice_shows_its_title_and_a_vat_inclusive_total(): void
    {
        $this->actingAs($this->owner)->post(route('bills.store'), [
            'abbreviated' => '1', 'payment_mode' => 'cash',
            'lines' => [['description' => 'Nails', 'quantity' => '1', 'rate' => '100', 'tax_category' => 'taxable']],
        ])->assertRedirect();

        $bill = Document::query()->sole();
        $this->assertTrue($bill->abbreviated);
        $this->assertSame('13.00', $bill->vat_amount);
        $this->get(route('bills.show', $bill))
            ->assertSee('Abbreviated Tax Invoice')->assertSee('including 13% VAT')->assertDontSee('VAT 13%')->assertSee('113.00');
    }

    public function test_an_abbreviated_tax_invoice_is_refused_above_the_limit_or_with_a_buyer_pan(): void
    {
        $line = ['description' => 'Cement', 'quantity' => '1', 'tax_category' => 'taxable'];
        $this->actingAs($this->owner);

        $this->post(route('bills.store'), ['abbreviated' => '1', 'buyer_name' => 'Ram', 'payment_mode' => 'cash', 'lines' => [$line + ['rate' => '9000']]])
            ->assertSessionHasErrors('lines');
        $this->post(route('bills.store'), ['abbreviated' => '1', 'buyer_pan' => '601234567', 'payment_mode' => 'cash', 'lines' => [$line + ['rate' => '100']]])
            ->assertSessionHasErrors('lines');

        $this->assertSame(0, Document::query()->count());
    }

    public function test_a_business_without_vat_cannot_issue_an_abbreviated_tax_invoice(): void
    {
        $this->owner->business->update(['vat_registered' => false]);

        $this->actingAs($this->owner)->get(route('bills.create'))->assertDontSee('Abbreviated tax invoice');
        $this->post(route('bills.store'), ['abbreviated' => '1', 'payment_mode' => 'cash',
            'lines' => [['description' => 'Nails', 'quantity' => '1', 'rate' => '100', 'tax_category' => 'exempt']]])->assertSessionHasErrors('lines');
    }
}
