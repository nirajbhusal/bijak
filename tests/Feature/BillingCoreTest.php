<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\TaxCategory;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Document;
use App\Services\AuditLogger;
use App\Services\Cbms\CbmsException;
use App\Services\Cbms\CbmsGateway;
use App\Services\Cbms\CbmsSyncer;
use App\Services\Cbms\HttpCbmsGateway;
use App\Services\DocumentIssuer;
use App\Support\FiscalYear;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BillingCoreTest extends TestCase
{
    use RefreshDatabase;

    private Business $shop;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 10:00:00');
        $this->shop = Business::create(['name' => 'Test Kirana', 'pan' => '123456789', 'category' => 'kirana']);
    }

    private function issue(array $overrides = []): Document
    {
        return app(DocumentIssuer::class)->issue($this->shop, $overrides + [
            'buyer_name' => 'Ram', 'lines' => [['description' => 'Rice 25kg', 'quantity' => '2', 'rate' => '2500.00']],
        ]);
    }

    public function test_fiscal_year_and_bs_date(): void
    {
        $this->assertSame('2083-09-07', FiscalYear::toBs(Carbon::parse('2026-12-22')));
        $this->assertSame('2083.084', FiscalYear::for(Carbon::parse('2026-12-22')));
        $this->assertSame('2082.083', FiscalYear::for(Carbon::parse('2026-07-16'))); // last day of Ashadh
        $this->assertSame('2083.084', FiscalYear::for(Carbon::parse('2026-07-17'))); // 1 Shrawan
    }

    public function test_invoice_totals_with_mixed_tax_categories(): void
    {
        $doc = $this->issue(['lines' => [
            ['description' => 'Soap', 'quantity' => '3', 'rate' => '33.33', 'discount' => '0.99'],
            ['description' => 'Rice', 'quantity' => '1.250', 'rate' => '99.99', 'tax_category' => TaxCategory::Exempt],
        ]]);

        $this->assertSame('99.00', $doc->taxable_amount);   // 99.99 - 0.99
        $this->assertSame('124.99', $doc->exempt_amount);   // 124.9875 rounded
        $this->assertSame('12.87', $doc->vat_amount);
        $this->assertSame('236.86', $doc->total_amount);
        $this->assertSame('2083-09-07', $doc->issued_on_bs);
    }

    public function test_numbers_are_gapless_per_fiscal_year_and_type(): void
    {
        $a = $this->issue();
        try {
            $this->issue(['lines' => [['description' => 'bad', 'quantity' => '1', 'rate' => '10', 'discount' => '11']]]);
        } catch (\InvalidArgumentException) {
        }
        $b = $this->issue();
        $note = $this->issue(['type' => DocumentType::CreditNote, 'reference_document_id' => $a->id, 'reason' => 'Returned']);

        Carbon::setTestNow('2027-07-20 10:00:00'); // next fiscal year
        $c = $this->issue();

        $this->assertSame([1, 2, 1, 1], [$a->number, $b->number, $note->number, $c->number]);
        $this->assertSame('2084.085', $c->fiscal_year);
    }

    public function test_notes_require_reference_and_reason(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->issue(['type' => DocumentType::CreditNote, 'reason' => 'x']);
    }

    public function test_issued_documents_cannot_be_edited_or_deleted_even_with_raw_sql(): void
    {
        $doc = $this->issue();

        foreach ([
            fn () => DB::table('documents')->where('id', $doc->id)->update(['total_amount' => '1.00']),
            fn () => DB::table('documents')->where('id', $doc->id)->delete(),
            fn () => DB::table('document_lines')->where('document_id', $doc->id)->update(['rate' => '1.00']),
            fn () => DB::table('document_lines')->where('document_id', $doc->id)->delete(),
            fn () => DB::table('audit_logs')->delete(),
            fn () => DB::table('documents')->where('id', $doc->id)->update(['print_count' => -1 + 0]),
        ] as $i => $attack) {
            try {
                DB::transaction($attack);
                if ($i < 5) {
                    $this->fail("Attack #{$i} was not blocked");
                }
            } catch (QueryException $e) {
                $this->assertStringContainsString('bijak:', $e->getMessage());
            }
        }
        $this->assertSame('5650.00', $doc->fresh()->total_amount);
    }

    public function test_reprints_are_counted_and_labelled(): void
    {
        $issuer = app(DocumentIssuer::class);
        $doc = $this->issue();

        $this->assertSame('Tax Invoice', $issuer->recordPrint($doc));
        $this->assertSame('Copy of Original (1)', $issuer->recordPrint($doc));
        $this->assertSame(2, $doc->fresh()->print_count);
    }

    public function test_audit_chain_detects_tampering(): void
    {
        $this->issue();
        $this->issue();
        $audit = app(AuditLogger::class);
        $this->assertNull($audit->firstBrokenRow());

        // Simulate someone with superuser access bypassing the trigger.
        DB::statement('ALTER TABLE audit_logs DISABLE TRIGGER audit_immutable');
        $second = AuditLog::orderBy('id')->skip(1)->first();
        DB::table('audit_logs')->where('id', $second->id)->update(['data' => json_encode(['total' => '1.00'])]);
        DB::statement('ALTER TABLE audit_logs ENABLE TRIGGER audit_immutable');

        $this->assertSame($second->id, $audit->firstBrokenRow());
    }

    public function test_offline_sale_is_queued_then_delivered(): void
    {
        $gateway = new class implements CbmsGateway
        {
            public bool $online = false;

            public array $sent = [];

            public function submit(Document $document, bool $realtime): void
            {
                if (! $this->online) {
                    throw new CbmsException('offline');
                }
                $this->sent[] = [$document->number, $realtime];
            }
        };
        $this->app->instance(CbmsGateway::class, $gateway);
        $syncer = app(CbmsSyncer::class);

        $doc = $this->issue();
        $this->assertFalse($syncer->sync($doc));
        $this->assertSame('failed', $doc->fresh()->sync_status);

        $gateway->online = true;
        $this->assertSame(1, $syncer->syncPending());
        $doc->refresh();
        $this->assertSame(['synced', false, 2], [$doc->sync_status, $doc->synced_realtime, $doc->sync_attempts]);
        $this->assertSame([[1, false]], $gateway->sent);
    }

    public function test_cbms_http_payload(): void
    {
        Http::fake(['*' => Http::response('200')]);
        $doc = $this->issue(['buyer_pan' => '987654321']);

        (new HttpCbmsGateway('https://cbms.test', 'u', 'p'))->submit($doc, true);

        Http::assertSent(function ($request) {
            $d = $request->data();

            return $request->url() === 'https://cbms.test/api/bill'
                && $d['seller_pan'] === '123456789' && $d['buyer_pan'] === '987654321'
                && $d['fiscal_year'] === '2083.084' && $d['invoice_number'] === '1'
                && $d['invoice_date'] === '2083.09.07' && $d['total_sales'] === 5650.0
                && $d['taxable_sales_vat'] === 5000.0 && $d['vat'] === 650.0 && $d['isrealtime'] === true;
        });
    }
}
