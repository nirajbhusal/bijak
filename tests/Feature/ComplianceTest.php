<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Document;
use App\Models\User;
use App\Services\Cbms\CbmsGateway;
use App\Services\Cbms\CbmsSyncer;
use App\Services\Cbms\HttpCbmsGateway;
use App\Services\CreditNoteIssuer;
use App\Services\DocumentIssuer;
use App\Support\FiscalYear;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ComplianceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware']);
        $this->owner = User::factory()->create(['business_id' => $business->id, 'name' => 'Asha']);
        $this->app->instance(CbmsGateway::class, new HttpCbmsGateway('https://cbms.test', 'u', 'p'));
    }

    private function bill(string $rate = '1000.00', ?string $buyer = 'Ram'): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, [
            'buyer_name' => $buyer, 'issued_by' => $this->owner->id,
            'lines' => [['description' => 'Cement', 'quantity' => '2', 'rate' => $rate]],
        ]);
    }

    private function creditNote(Document $bill): Document
    {
        return app(CreditNoteIssuer::class)->issue($bill, [$bill->lines()->value('id') => '1'], 'Damaged', $this->owner->id);
    }

    public function test_a_large_bill_must_name_the_buyer(): void
    {
        $this->assertSame('10000.00', $this->bill('4424.78', null)->total_amount); // exactly at the limit is allowed

        $this->expectException(InvalidArgumentException::class);
        $this->bill('5000.00', null);
    }

    public function test_bill_payload_uses_the_field_names_cbms_expects(): void
    {
        Http::fake(['*' => Http::response('200')]);

        app(CbmsSyncer::class)->sync($this->bill());

        Http::assertSent(fn ($request) => array_key_exists('datetimeClient', $request->data())
            && ! array_key_exists('datetimeclient', $request->data())
            && $request['buyer_pan'] === '');
    }

    public function test_an_already_recorded_bill_counts_as_delivered(): void
    {
        Http::fake(['*' => Http::response('101')]);

        $this->assertTrue(app(CbmsSyncer::class)->sync($this->bill()));
    }

    /** @return array<string, array{string, int}> */
    public static function rejectedReturns(): array
    {
        return [
            'original bill missing (101)' => ['101', 200],
            'original bill missing (105)' => ['105', 200],
            'invalid model as JSON on HTTP 400' => ['{"message":"104"}', 400],
        ];
    }

    #[DataProvider('rejectedReturns')]
    public function test_a_rejected_credit_note_stays_queued_for_retry(string $body, int $status): void
    {
        $note = $this->creditNote($this->bill());
        Http::fake(['*' => Http::response($body, $status)]);

        $this->assertFalse(app(CbmsSyncer::class)->sync($note));

        $this->assertSame('failed', $note->fresh()->sync_status);
    }

    public function test_a_credit_note_with_an_unknown_outcome_is_never_resent_automatically(): void
    {
        $note = $this->creditNote($this->bill());
        $online = false;
        Http::fake(function () use (&$online) {
            return $online ? Http::response('200') : throw new ConnectionException('cURL error 28: Operation timed out');
        });
        app(CbmsSyncer::class)->sync($note);
        $this->assertSame('uncertain', $note->fresh()->sync_status);

        $online = true;
        app(CbmsSyncer::class)->syncPending();
        $this->assertSame('uncertain', $note->fresh()->sync_status);

        app(CbmsSyncer::class)->syncPending(resendUncertain: true);
        $this->assertSame('synced', $note->fresh()->sync_status);
    }

    public function test_a_credit_note_that_never_left_is_retried(): void
    {
        $note = $this->creditNote($this->bill());
        Http::fake(fn () => throw new ConnectionException('cURL error 7: Failed to connect'));

        app(CbmsSyncer::class)->sync($note);

        $this->assertSame('failed', $note->fresh()->sync_status);
    }

    public function test_a_bill_with_an_unknown_outcome_is_retried_because_cbms_rejects_duplicates(): void
    {
        $bill = $this->bill();
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        app(CbmsSyncer::class)->sync($bill);

        $this->assertSame('failed', $bill->fresh()->sync_status);
    }

    public function test_sales_register_lists_bills_in_the_ird_column_layout(): void
    {
        Http::fake(['*' => Http::response('200')]);
        $returned = $this->bill('500.00');
        app(CreditNoteIssuer::class)->issue($returned, [$returned->lines()->value('id') => '2'], 'Cancelled', $this->owner->id);
        $kept = $this->bill('1000.00');
        app(CbmsSyncer::class)->sync($kept);
        app(DocumentIssuer::class)->recordPrint($kept, $this->owner->id);

        $csv = $this->actingAs($this->owner)->get(route('reports.sales-register', ['format' => 'csv']))->assertOk()->streamedContent();
        $rows = array_map('str_getcsv', explode("\n", trim($csv)));

        $this->assertSame(['Fiscal_Year', 'Bill_no', 'Customer_name', 'Customer_pan', 'Bill_Date', 'Amount', 'Discount', 'Taxable_Amount',
            'Tax_Amount', 'Total_Amount', 'Sync_with_IRD', 'Is_Bill_Printed', 'Is_Bill_Active', 'Printed_Time', 'Entered_By', 'Printed_By',
            'Is_Realtime', 'Payment_Method', 'VAT_Refund_Amount', 'Transaction_Id'], $rows[0]);
        $first = array_combine($rows[0], $rows[1]);
        $second = array_combine($rows[0], $rows[2]);
        $this->assertSame(['1', 'No', 'No', 'No'], [$first['Bill_no'], $first['Sync_with_IRD'], $first['Is_Bill_Printed'], $first['Is_Bill_Active']]);
        $this->assertSame(
            ['2', 'Ram', '2000.00', '260.00', '2260.00', 'Yes', 'Yes', 'Yes', 'Asha', 'Asha', 'Yes'],
            [$second['Bill_no'], $second['Customer_name'], $second['Taxable_Amount'], $second['Tax_Amount'], $second['Total_Amount'],
                $second['Sync_with_IRD'], $second['Is_Bill_Printed'], $second['Is_Bill_Active'], $second['Entered_By'], $second['Printed_By'], $second['Is_Realtime']],
        );
        $this->assertCount(3, $rows);

        $this->get(route('reports.sales-register'))->assertOk()->assertSee('Sync_with_IRD')->assertSee('2260.00');
    }

    public function test_sales_register_is_private_to_the_business(): void
    {
        $this->bill();
        $other = Business::create(['name' => 'Other Shop', 'pan' => '111222333', 'category' => 'retail']);
        $stranger = User::factory()->create(['business_id' => $other->id]);

        $this->get(route('reports.sales-register'))->assertRedirect(route('login'));
        $this->actingAs($stranger)->get(route('reports.sales-register'))->assertOk()->assertDontSee('Ram');
    }

    public function test_logins_and_logouts_are_written_to_the_audit_log(): void
    {
        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'wrong']);
        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password']);
        $this->post(route('logout'));

        $this->assertDatabaseHas('audit_logs', ['action' => 'login.failed', 'user_id' => null]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $this->owner->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'logout', 'user_id' => $this->owner->id]);
    }

    public function test_bill_shows_the_amount_in_words_and_a_signature_line(): void
    {
        $bill = $this->bill('2680.00', 'Ram');

        $this->actingAs($this->owner)->get(route('bills.show', $bill))
            ->assertOk()
            ->assertSee('Six thousand fifty-six rupees and eighty paisa only')
            ->assertSee('Authorized Signature');
    }

    public function test_amounts_are_spelled_with_lakh_and_crore(): void
    {
        $this->assertSame('One crore twenty-three lakh forty-five thousand six hundred seventy-eight rupees only', Money::inWords(1234567800));
        $this->assertSame('One rupee and five paisa only', Money::inWords(105));
        $this->assertSame('Zero rupees only', Money::inWords(0));
    }

    public function test_sales_book_totals_one_bs_month(): void
    {
        $this->bill('1000.00');
        $this->bill('500.00');
        $month = substr(FiscalYear::toBs(now()), 0, 7);

        $this->actingAs($this->owner)->get(route('reports.sales-book', ['month' => $month]))
            ->assertOk()
            ->assertSee('Himal Hardware')
            ->assertSeeInOrder(['Total amount', '3000.00', '390.00']);
        $this->get(route('reports.sales-book', ['month' => '2070-01']))->assertOk()->assertSee('No bills in 2070-01');
    }

    public function test_activity_log_report_lists_only_this_business(): void
    {
        $this->bill();
        $other = Business::create(['name' => 'Other Shop', 'pan' => '111222333', 'category' => 'retail']);
        $stranger = User::factory()->create(['business_id' => $other->id]);

        $this->actingAs($this->owner)->get(route('reports.activity'))->assertOk()->assertSee('Document #');
        $this->actingAs($stranger)->get(route('reports.activity'))->assertOk()->assertSee('Nothing recorded yet.');
    }
}
