<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Models\Business;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\User;
use App\Services\DocumentIssuer;
use App\Services\Ledger;
use App\Services\PaymentRecorder;
use App\Services\PurchaseRecorder;
use App\Support\FiscalYear;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class MoneyInAndOutTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $today;

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware', 'vat_registered' => true]);
        $this->owner = User::factory()->create(['business_id' => $business->id]);
        $this->today = FiscalYear::toBs(now());
    }

    private function bill(): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, [
            'buyer_name' => 'Ram', 'buyer_pan' => '987654321', 'issued_by' => $this->owner->id,
            'lines' => [['description' => 'Cement', 'quantity' => '2', 'rate' => '1000.00']],
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function purchase(array $overrides = []): Purchase
    {
        return app(PurchaseRecorder::class)->record($this->owner->business, $overrides + [
            'supplier_name' => 'Shivam Cement', 'supplier_pan' => '300000001', 'bill_number' => 'A-17',
            'bill_date_bs' => $this->today, 'taxable_amount' => '1000', 'vat_amount' => '130',
        ], $this->owner->id);
    }

    public function test_a_debit_note_adds_a_numbered_charge_to_a_bill_without_changing_it(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->owner)->get(route('debit-notes.create', $bill))->assertOk();
        $this->post(route('debit-notes.store', $bill), [
            'reason' => 'Delivery was left off',
            'lines' => [['description' => 'Delivery', 'quantity' => '1', 'rate' => '200', 'tax_category' => 'taxable'], ['description' => '', 'rate' => '']],
        ])->assertRedirect();

        $note = Document::query()->where('type', DocumentType::DebitNote)->sole();
        $this->assertSame(1, $note->number);
        $this->assertSame($bill->id, $note->reference_document_id);
        $this->assertSame('226.00', $note->total_amount);
        $this->assertSame('unsupported', $note->sync_status);
        $this->assertSame('2260.00', $bill->fresh()->total_amount);
        $this->assertSame(248600, app(Ledger::class)->billOutstanding($bill));

        $this->get(route('bills.show', $note))->assertOk()->assertSee('Debit Note')->assertSee('Delivery was left off');
        $this->get(route('bills.index', ['type' => 'debit_note']))->assertOk()->assertSee('for bill 1');
        $this->get(route('bills.show', $bill))->assertSee('Debit note #1')->assertDontSee('Cancel bill');
        $this->get(route('reports.sales-book'))->assertSee('DN 1');
    }

    public function test_a_debit_note_needs_a_reason_and_a_charge(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->owner)->post(route('debit-notes.store', $bill), ['reason' => '', 'lines' => [['description' => 'Delivery', 'rate' => '200']]])
            ->assertSessionHasErrors('reason');
        $this->post(route('debit-notes.store', $bill), ['reason' => 'Left off', 'lines' => [['description' => '', 'rate' => '']]])
            ->assertSessionHasErrors('lines');
        $this->assertSame(0, Document::query()->where('type', DocumentType::DebitNote)->count());
    }

    public function test_receiving_a_payment_makes_a_numbered_receipt_and_lowers_what_is_owed(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->owner)->get(route('payments.create', ['bill' => $bill->id]))->assertOk()->assertSee('2260.00');
        $this->post(route('payments.store'), ['direction' => 'received', 'document_id' => $bill->id, 'amount' => '1000', 'paid_on_bs' => $this->today, 'mode' => 'cash'])
            ->assertRedirect();

        $payment = Payment::sole();
        $this->assertSame([1, 'Ram', '987654321', 'received'], [$payment->number, $payment->party_name, $payment->party_pan, $payment->direction]);
        $this->assertSame(126000, app(Ledger::class)->billOutstanding($bill));
        $this->get(route('payments.show', $payment))->assertOk()->assertSee('Payment Receipt')->assertSee('Payment Receipt');
        $this->get(route('bills.show', $bill))->assertSee('Receipt #1')->assertDontSee('Cancel bill');

        $this->post(route('payments.store'), ['direction' => 'received', 'document_id' => $bill->id, 'amount' => '1260.01', 'paid_on_bs' => $this->today, 'mode' => 'cash'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(1, Payment::count());
    }

    public function test_a_payment_against_a_bill_without_a_customer_name_is_accepted(): void
    {
        $bill = app(DocumentIssuer::class)->issue($this->owner->business, ['lines' => [['description' => 'Tea', 'quantity' => '1', 'rate' => '100.00']]]);

        $this->actingAs($this->owner)->post(route('payments.store'), ['direction' => 'received', 'document_id' => $bill->id, 'amount' => '113', 'paid_on_bs' => $this->today, 'mode' => 'cash'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Cash customer', Payment::sole()->party_name);
    }

    public function test_receipts_and_vouchers_are_numbered_separately_and_reject_bad_dates(): void
    {
        $recorder = app(PaymentRecorder::class);
        $business = $this->owner->business;
        $first = $recorder->record($business, ['direction' => 'received', 'party_name' => 'Sita', 'amount' => '50', 'paid_on_bs' => $this->today]);
        $second = $recorder->record($business, ['direction' => 'received', 'party_name' => 'Sita', 'amount' => '50', 'paid_on_bs' => $this->today]);
        $made = $recorder->record($business, ['direction' => 'made', 'party_name' => 'Landlord', 'amount' => '5000', 'paid_on_bs' => $this->today]);
        $this->assertSame([1, 2, 1], [$first->number, $second->number, $made->number]);

        foreach (['2083-13-01', '2083-01-40', '23-12-2026', '2099-01-01'] as $bad) {
            try {
                $recorder->record($business, ['direction' => 'made', 'party_name' => 'Landlord', 'amount' => '1', 'paid_on_bs' => $bad]);
                $this->fail("Accepted the date {$bad}");
            } catch (InvalidArgumentException) {
                $this->assertSame(3, Payment::count());
            }
        }
    }

    public function test_a_payment_can_be_voided_once_but_never_edited_or_deleted(): void
    {
        $bill = $this->bill();
        $payment = app(PaymentRecorder::class)->record($this->owner->business, ['direction' => 'received', 'document_id' => $bill->id, 'amount' => '2260', 'paid_on_bs' => $this->today]);
        $this->assertSame(0, app(Ledger::class)->billOutstanding($bill));

        foreach ([fn () => DB::table('payments')->where('id', $payment->id)->update(['amount' => '1.00']), fn () => DB::table('payments')->where('id', $payment->id)->delete()] as $tamper) {
            try {
                DB::transaction($tamper);
                $this->fail('The database allowed a payment to be changed.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('bijak:', $e->getMessage());
            }
        }

        $this->actingAs($this->owner)->post(route('payments.void', $payment), ['reason' => 'Cheque bounced'])->assertRedirect();
        $this->assertSame('Cheque bounced', $payment->fresh()->void_reason);
        $this->assertSame(226000, app(Ledger::class)->billOutstanding($bill));
        $this->post(route('payments.void', $payment), ['reason' => 'Again'])->assertSessionHasErrors('reason');
        $this->assertSame('Cheque bounced', $payment->fresh()->void_reason);
    }

    public function test_entering_a_purchase_shows_it_in_the_purchase_book(): void
    {
        $this->actingAs($this->owner)->post(route('purchases.store'), [
            'supplier_name' => 'Shivam Cement', 'supplier_pan' => '300000001', 'bill_number' => 'A-17', 'bill_date_bs' => $this->today,
            'taxable_amount' => '1000', 'vat_amount' => '130', 'exempt_amount' => '50',
        ])->assertRedirect(route('purchases.index'));

        $purchase = Purchase::sole();
        $this->assertSame('1180.00', $purchase->total_amount);
        $this->assertSame(FiscalYear::for(now()), $purchase->fiscal_year);
        $this->get(route('purchases.index'))->assertOk()->assertSee('Shivam Cement');
        $this->get(route('reports.purchase-book'))->assertOk()->assertSee('A-17')->assertSee('1050.00')->assertSee('130.00');
        $csv = $this->get(route('reports.purchase-book', ['format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('A-17,"Shivam Cement",300000001,1050.00,50.00,1000.00,130.00', $csv);
    }

    public function test_a_purchase_is_refused_when_it_is_a_duplicate_or_the_figures_are_wrong(): void
    {
        $this->purchase();
        $post = fn (array $overrides) => $this->actingAs($this->owner)->post(route('purchases.store'), $overrides + [
            'supplier_name' => 'Shivam Cement', 'supplier_pan' => '300000001', 'bill_number' => 'B-1', 'bill_date_bs' => $this->today, 'taxable_amount' => '1000', 'vat_amount' => '130',
        ]);

        $post(['bill_number' => 'A-17'])->assertSessionHasErrors('bill_number');
        $post(['vat_amount' => '200'])->assertSessionHasErrors('bill_number');
        $post(['taxable_amount' => '', 'vat_amount' => ''])->assertSessionHasErrors('bill_number');
        $post(['supplier_pan' => '12345'])->assertSessionHasErrors('supplier_pan');
        $post(['bill_date_bs' => '2083-13-01'])->assertSessionHasErrors('bill_number');
        $this->assertSame(1, Purchase::count());
    }

    public function test_paying_a_supplier_is_limited_to_what_is_owed_and_blocks_voiding_the_purchase(): void
    {
        $purchase = $this->purchase();

        $this->actingAs($this->owner)->post(route('payments.store'), ['direction' => 'made', 'purchase_id' => $purchase->id, 'amount' => '1200', 'paid_on_bs' => $this->today, 'mode' => 'bank'])
            ->assertSessionHasErrors('amount');
        $this->post(route('payments.store'), ['direction' => 'made', 'purchase_id' => $purchase->id, 'amount' => '1130', 'paid_on_bs' => $this->today, 'mode' => 'bank', 'reference' => 'TXN-9'])
            ->assertRedirect();
        $payment = Payment::sole();
        $this->assertSame('Shivam Cement', $payment->party_name);
        $this->assertSame(0, app(Ledger::class)->purchaseOutstanding($purchase));
        $this->get(route('payments.index', ['direction' => 'made']))->assertOk()->assertSee('Purchase A-17');

        $this->post(route('purchases.void', $purchase), ['reason' => 'Entered twice'])->assertSessionHasErrors('void');
        $this->post(route('payments.void', $payment), ['reason' => 'Wrong bill']);
        $this->post(route('purchases.void', $purchase), ['reason' => 'Entered twice'])->assertSessionHasNoErrors();
        $this->assertNotNull($purchase->fresh()->voided_at);
        $this->get(route('reports.purchase-book'))->assertDontSee('A-17');
        $this->purchase();
        $this->assertSame(2, Purchase::count());
    }

    public function test_another_business_cannot_see_or_use_these_records(): void
    {
        $bill = $this->bill();
        $purchase = $this->purchase();
        $payment = app(PaymentRecorder::class)->record($this->owner->business, ['direction' => 'received', 'party_name' => 'Sita', 'amount' => '50', 'paid_on_bs' => $this->today]);
        $other = User::factory()->create(['business_id' => Business::create(['name' => 'Other', 'pan' => '111111111', 'category' => 'cafe'])->id]);

        $this->actingAs($other)->get(route('payments.show', $payment))->assertNotFound();
        $this->get(route('debit-notes.create', $bill))->assertNotFound();
        $this->post(route('purchases.void', $purchase), ['reason' => 'x'])->assertNotFound();
        $this->post(route('payments.void', $payment), ['reason' => 'x'])->assertNotFound();
        $this->post(route('payments.store'), ['direction' => 'received', 'document_id' => $bill->id, 'amount' => '10', 'paid_on_bs' => $this->today, 'mode' => 'cash'])->assertSessionHasErrors('amount');
        $this->post(route('payments.store'), ['direction' => 'made', 'purchase_id' => $purchase->id, 'amount' => '10', 'paid_on_bs' => $this->today, 'mode' => 'cash'])->assertSessionHasErrors('amount');
        $this->get(route('purchases.index'))->assertDontSee('Shivam Cement');
        $this->assertSame(1, Payment::count());
    }
}
