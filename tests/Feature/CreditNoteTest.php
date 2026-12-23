<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Models\Business;
use App\Models\Document;
use App\Models\User;
use App\Services\DocumentIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditNoteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->ownerOf(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware']);
    }

    /** @param array<string, mixed> $business */
    private function ownerOf(array $business): User
    {
        return User::factory()->create(['business_id' => Business::create($business)->id]);
    }

    /** @param list<array<string, mixed>> $lines */
    private function billWith(array $lines): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, ['buyer_name' => 'Ram', 'buyer_pan' => '987654321', 'lines' => $lines])->load('lines');
    }

    private function cementAndNails(): Document
    {
        return $this->billWith([
            ['description' => 'Cement', 'quantity' => '10', 'rate' => '800.00', 'discount' => '500.00'],
            ['description' => 'Nails', 'quantity' => '2.500', 'rate' => '200.00'],
        ]);
    }

    /** @param array<int, string> $quantities */
    private function returnItems(Document $bill, array $quantities, string $reason = 'Damaged')
    {
        return $this->actingAs($this->owner)->post(route('credit-notes.store', $bill), ['reason' => $reason, 'quantities' => $quantities]);
    }

    public function test_partial_return_credits_a_proportional_amount_and_vat(): void
    {
        $bill = $this->cementAndNails();
        [$cement, $nails] = $bill->lines->all();

        $response = $this->returnItems($bill, [$cement->id => '4', $nails->id => '0']);

        $note = Document::where('type', DocumentType::CreditNote)->sole();
        $response->assertRedirect(route('bills.show', $note));
        $this->assertSame(
            [1, $bill->id, 'Damaged', 'Ram', '987654321', '3000.00', '390.00', '3390.00', $this->owner->id],
            [$note->number, $note->reference_document_id, $note->reason, $note->buyer_name, $note->buyer_pan,
                $note->taxable_amount, $note->vat_amount, $note->total_amount, $note->issued_by],
        );
        $line = $note->lines()->sole();
        $this->assertSame([$cement->id, '4.000', '3000.00'], [$line->reference_line_id, $line->quantity, $line->amount]);

        $this->get(route('bills.show', $note))->assertOk()->assertSeeInOrder(['Credit Note', 'Against bill no:', 'Damaged', 'Cement', '3,390.00']);
        $this->get(route('bills.show', $bill))->assertOk()->assertSee('Returns on this bill')->assertSee('Return items');
        $this->get(route('bills.index', ['type' => 'credit_note']))->assertOk()->assertSee('for bill 1');
    }

    public function test_cannot_return_more_than_was_sold_across_several_notes(): void
    {
        $bill = $this->cementAndNails();
        $cement = $bill->lines->first();
        $this->returnItems($bill, [$cement->id => '7']);

        $this->returnItems($bill, [$cement->id => '3.001'])->assertSessionHasErrors('quantities');

        $this->assertSame(1, Document::where('type', DocumentType::CreditNote)->count());
        $this->returnItems($bill, [$cement->id => '3'])->assertSessionHasNoErrors();
    }

    public function test_split_returns_add_up_exactly_to_the_original_bill(): void
    {
        $bill = $this->billWith([['description' => 'Washer', 'quantity' => '3', 'rate' => '0.05']]);
        $washer = $bill->lines->first();
        $this->assertSame(['0.15', '0.02'], [$bill->taxable_amount, $bill->vat_amount]);

        foreach (range(1, 3) as $ignored) {
            $this->returnItems($bill, [$washer->id => '1'])->assertSessionHasNoErrors();
        }

        $notes = Document::where('type', DocumentType::CreditNote)->orderBy('id')->get();
        $this->assertSame(['0.05', '0.05', '0.05'], $notes->pluck('taxable_amount')->all());
        $this->assertSame(['0.01', '0.01', '0.00'], $notes->pluck('vat_amount')->all());
        $this->get(route('bills.show', $bill))->assertOk()->assertDontSee('Return items');
        $this->get(route('credit-notes.create', $bill))->assertOk()->assertSee('Fully returned');
    }

    public function test_returning_everything_reverses_the_whole_bill(): void
    {
        $bill = $this->cementAndNails();
        [$cement, $nails] = $bill->lines->all();

        $this->returnItems($bill, [$cement->id => '10', $nails->id => '2.5']);

        $note = Document::where('type', DocumentType::CreditNote)->sole();
        $this->assertSame([$bill->taxable_amount, $bill->vat_amount, $bill->total_amount], [$note->taxable_amount, $note->vat_amount, $note->total_amount]);
        $this->get(route('dashboard'))->assertOk()->assertSee('Rs 0.00');
    }

    public function test_a_reason_and_at_least_one_quantity_are_required(): void
    {
        $bill = $this->cementAndNails();
        $cement = $bill->lines->first();

        $this->returnItems($bill, [$cement->id => '1'], '')->assertSessionHasErrors('reason');
        $this->returnItems($bill, [$cement->id => '0'])->assertSessionHasErrors('quantities');
        $this->returnItems($bill, [$cement->id => '-1'])->assertSessionHasErrors('quantities.'.$cement->id);

        $this->assertSame(0, Document::where('type', DocumentType::CreditNote)->count());
    }

    public function test_lines_from_another_bill_are_ignored(): void
    {
        $bill = $this->cementAndNails();
        $otherLine = $this->billWith([['description' => 'Paint', 'quantity' => '1', 'rate' => '900']])->lines->first();

        $this->returnItems($bill, [$otherLine->id => '1'])->assertSessionHasErrors('quantities');

        $this->assertSame(0, Document::where('type', DocumentType::CreditNote)->count());
    }

    public function test_only_the_owning_business_can_return_and_only_against_a_bill(): void
    {
        $bill = $this->cementAndNails();
        $cement = $bill->lines->first();
        $stranger = $this->ownerOf(['name' => 'Other Shop', 'pan' => '111222333', 'category' => 'retail']);

        $this->actingAs($stranger)->get(route('credit-notes.create', $bill))->assertNotFound();
        $this->actingAs($stranger)->post(route('credit-notes.store', $bill), ['reason' => 'x', 'quantities' => [$cement->id => '1']])->assertNotFound();
        $this->assertSame(0, Document::where('type', DocumentType::CreditNote)->count());

        $this->returnItems($bill, [$cement->id => '1']);
        $note = Document::where('type', DocumentType::CreditNote)->sole();
        $this->actingAs($this->owner)->get(route('credit-notes.create', $note))->assertNotFound();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $bill = $this->cementAndNails();

        $this->get(route('credit-notes.create', $bill))->assertRedirect(route('login'));
        $this->post(route('credit-notes.store', $bill), ['reason' => 'x'])->assertRedirect(route('login'));
    }
}
